<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipPayment;
use App\Support\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        $search = $request->get('search');
        $query  = Member::latest();

        // Applications that look like bot spam (links in names, throwaway emails…).
        $spamIds = Member::where('status', '!=', 'approved')->get()
            ->filter(fn (Member $m) => \App\Support\SpamGuard::looksLikeSpam($m))->pluck('id');

        if ($status === 'spam') {
            $query->whereIn('id', $spamIds);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('organization', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%");
            });
        }

        $members = $query->paginate(20)->withQueryString();

        $counts = [
            'all'      => Member::count(),
            'pending'  => Member::where('status', 'pending')->count(),
            'approved' => Member::where('status', 'approved')->count(),
            'rejected' => Member::where('status', 'rejected')->count(),
            'spam'     => $spamIds->count(),
            'blocked'  => \App\Support\SpamGuard::blockedCount(30),
        ];
        $spamIds = $spamIds->flip();

        return view('admin.members.index', compact('members', 'status', 'search', 'counts', 'spamIds'));
    }

    public function create()
    {
        return view('admin.members.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'surname'               => ['nullable', 'string', 'max:255'],
            'identification_number' => ['nullable', 'string', 'max:100'],
            'nationality'           => ['nullable', 'string', 'max:100'],
            'residential_address'   => ['nullable', 'string', 'max:500'],
            'postal_address'        => ['nullable', 'string', 'max:500'],
            'email'                 => ['required', 'email', 'unique:members,email'],
            'phone'                 => ['nullable', 'string', 'max:30'],
            'organization'          => ['nullable', 'string', 'max:255'],
            'category'              => ['required', 'in:Professional,Student,Associate,Institutional'],
            'status'                => ['required', 'in:pending,approved,rejected'],
            'motivation'            => ['nullable', 'string', 'max:1000'],
            'notes'                 => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['status'] === 'approved') {
            $data['membership_number'] = Member::generateMembershipNumber();
            $data['approved_at']       = now();
        }

        $member = Member::create($data);

        return redirect()->route('admin.members.show', $member)->with('success', 'Member added successfully.');
    }

    public function show(Member $member)
    {
        $member->load('payments.verifier');
        return view('admin.members.show', compact('member'));
    }

    public function edit(Member $member)
    {
        return view('admin.members.edit', compact('member'));
    }

    public function update(Request $request, Member $member)
    {
        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'surname'               => ['nullable', 'string', 'max:255'],
            'identification_number' => ['nullable', 'string', 'max:100'],
            'nationality'           => ['nullable', 'string', 'max:100'],
            'residential_address'   => ['nullable', 'string', 'max:500'],
            'postal_address'        => ['nullable', 'string', 'max:500'],
            'email'                 => ['required', 'email', 'unique:members,email,' . $member->id],
            'phone'                 => ['nullable', 'string', 'max:30'],
            'organization'          => ['nullable', 'string', 'max:255'],
            'category'              => ['required', 'in:Professional,Student,Associate,Institutional'],
            'notes'                 => ['nullable', 'string', 'max:2000'],
        ]);

        $member->update($data);

        return redirect()->route('admin.members.show', $member)->with('success', 'Member updated.');
    }

    public function approve(Request $request, Member $member)
    {
        // Keep the number if the member was approved before (e.g. re-approved after a rejection).
        $number = $member->membership_number ?: Member::generateMembershipNumber();

        $member->update([
            'status'            => 'approved',
            'membership_number' => $number,
            'approved_at'       => $member->approved_at ?? now(),
        ]);

        if ($request->boolean('notify', true)) {
            Notifier::approved($member->fresh());
        }

        return back()->with('success', "Member approved. Membership number: {$number}"
            . ($request->boolean('notify', true) && Notifier::enabled('email_on_approval') ? '. Welcome email with card and letter sent.' : '.'));
    }

    public function reject(Request $request, Member $member)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);

        $member->update([
            'status' => 'rejected',
            'notes'  => trim(($member->notes ? $member->notes . "\n" : '') . (! empty($data['reason']) ? 'Rejected ' . now()->format('Y-m-d') . ': ' . $data['reason'] : '')) ?: $member->notes,
        ]);

        if ($request->boolean('notify', true)) {
            Notifier::rejected($member, $data['reason'] ?? null);
        }

        return back()->with('success', 'Member rejected.');
    }

    /**
     * Verify the member's oldest pending payment. Applications made before
     * payment records existed only have a proof file on the member, so a
     * record is created for those first.
     */
    public function verifyPayment(Request $request, Member $member)
    {
        $payment = $member->payments()->pending()->oldest()->first();

        if (! $payment) {
            $payment = $member->payments()->create([
                'amount'        => $member->annualFee(),
                'currency'      => Member::feeCurrency(),
                'payment_proof' => $member->payment_proof,
                'paid_on'       => $member->created_at?->toDateString(),
                'status'        => 'pending',
            ]);
        }

        return $this->verifyMemberPayment($request, $member, $payment);
    }

    public function verifyMemberPayment(Request $request, Member $member, MembershipPayment $payment)
    {
        abort_unless($payment->member_id === $member->id, 404);

        if ($payment->status === 'verified') {
            return back()->with('success', 'That payment is already verified.');
        }

        DB::transaction(fn () => $member->applyVerifiedPayment($payment, $request->user()?->id));
        Notifier::paymentReceipt($payment->fresh('member'));

        return back()->with('success', 'Payment verified for ' . $member->name . '. Membership valid until '
            . $member->fresh()->membership_expires_at->format('M d, Y') . '.');
    }

    public function rejectMemberPayment(Request $request, Member $member, MembershipPayment $payment)
    {
        abort_unless($payment->member_id === $member->id, 404);

        if ($payment->status === 'verified') {
            return back()->withErrors(['payment' => 'A verified payment cannot be rejected.']);
        }

        $data = $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);

        $payment->update([
            'status'      => 'rejected',
            'verified_at' => now(),
            'verified_by' => $request->user()?->id,
            'notes'       => $data['notes'] ?? $payment->notes,
        ]);
        $member->refreshPaymentStatus();

        return back()->with('success', 'Payment rejected.');
    }

    /**
     * Record a payment received outside the website (cash, bank transfer
     * seen on a statement, etc.). It is verified immediately.
     */
    public function storePayment(Request $request, Member $member)
    {
        $data = $request->validate([
            'amount'         => ['required', 'numeric', 'min:0', 'max:9999999'],
            'payment_method' => ['required', 'in:' . implode(',', array_keys(MembershipPayment::METHODS))],
            'reference'      => ['nullable', 'string', 'max:255'],
            'paid_on'        => ['required', 'date', 'before_or_equal:today'],
            'payment_proof'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->hasFile('payment_proof')) {
            $data['payment_proof'] = $request->file('payment_proof')->store('payment-proofs', 'public');
        }

        $payment = DB::transaction(function () use ($member, $data, $request) {
            $payment = $member->payments()->create($data + [
                'currency' => Member::feeCurrency(),
                'status'   => 'pending',
            ]);
            $member->applyVerifiedPayment($payment, $request->user()?->id);

            return $payment;
        });
        Notifier::paymentReceipt($payment->fresh('member'));

        return back()->with('success', 'Payment recorded. Membership valid until '
            . $member->fresh()->membership_expires_at->format('M d, Y') . '.');
    }

    /** Everything held on one member, for an access request (privacy notice). */
    public function exportData(Member $member)
    {
        $name = 'hiaswana-data-' . ($member->membership_number ? $member->fileSafeNumber() : Str::slug($member->full_name ?: 'member-' . $member->id)) . '.zip';
        return response()->download(\App\Support\MemberData::export($member), $name, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /** Erasure that keeps financial records: personal data removed, payments kept. */
    public function anonymise(Request $request, Member $member)
    {
        $request->validate(['confirm' => ['required', 'in:ANONYMISE']], ['confirm.in' => 'Type ANONYMISE to confirm.']);
        \App\Support\MemberData::anonymise($member);

        return redirect()->route('admin.members.show', $member)->with('success', 'Personal data removed. Payments and receipts were kept as anonymous financial records.');
    }

    public function destroy(Member $member)
    {
        $member->delete();
        return redirect()->route('admin.members.index')->with('success', 'Member deleted.');
    }

    /** Delete every unapproved application that looks like spam, with its uploaded files. */
    public function deleteSpam()
    {
        $spam = Member::where('status', '!=', 'approved')->get()->filter(fn (Member $m) => \App\Support\SpamGuard::looksLikeSpam($m));
        $spam->each->delete();

        return redirect()->route('admin.members.index')->with('success', $spam->count() . ' spam ' . Str::plural('application', $spam->count()) . ' deleted.');
    }

    public function export(): StreamedResponse
    {
        $members = Member::where('status', 'approved')->orderBy('approved_at')->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="hiaswana-members-' . now()->format('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($members) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Membership No.', 'Name', 'Surname', 'ID/Passport No.', 'Nationality', 'Email', 'Contact Number', 'Organization', 'Category', 'Residential Address', 'Postal Address', 'Approved Date', 'Payment Status', 'Membership Expires']);
            foreach ($members as $m) {
                fputcsv($handle, [
                    $m->membership_number,
                    $m->name,
                    $m->surname,
                    $m->identification_number,
                    $m->nationality,
                    $m->email,
                    $m->phone,
                    $m->organization,
                    $m->category,
                    $m->residential_address,
                    $m->postal_address,
                    $m->approved_at?->format('Y-m-d'),
                    $m->payment_status,
                    $m->membership_expires_at?->format('Y-m-d'),
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }
}


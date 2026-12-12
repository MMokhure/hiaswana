<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NoticeMail;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipPayment;
use App\Support\Notifier;
use App\Support\Receipts;
use Illuminate\Http\Request;

class DonationController extends Controller
{
    public function index(Request $request)
    {
        $q = Donation::with('member', 'recorder')->latest('received_on')->latest('id');
        if ($s = $request->get('search')) {
            $q->where(fn ($w) => $w->where('donor_name', 'like', "%{$s}%")->orWhere('donor_email', 'like', "%{$s}%")
                ->orWhere('organisation', 'like', "%{$s}%")->orWhere('receipt_number', 'like', "%{$s}%")->orWhere('purpose', 'like', "%{$s}%"));
        }
        if ($y = $request->get('year')) {
            $q->whereYear('received_on', $y);
        }
        $total = (float) (clone $q)->sum('amount');
        $donations = $q->paginate(30)->withQueryString();

        return view('admin.finance.donations', compact('donations', 'total'));
    }

    public function create()
    {
        return view('admin.finance.donation-form', ['donation' => new Donation(['received_on' => now(), 'currency' => Member::feeCurrency()])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $donation = Donation::create($data + [
            'currency'       => Member::feeCurrency(),
            'receipt_number' => Receipts::nextNumber(),
            'recorded_by'    => $request->user()?->id,
        ]);

        if ($request->boolean('email_receipt') && $donation->donor_email) {
            $this->sendReceipt($donation);
        }

        return redirect()->route('admin.donations.index')->with('success', "Donation recorded. Receipt {$donation->receipt_number}.");
    }

    public function edit(Donation $donation)
    {
        return view('admin.finance.donation-form', compact('donation'));
    }

    public function update(Request $request, Donation $donation)
    {
        $donation->update($this->validated($request));
        return redirect()->route('admin.donations.index')->with('success', 'Donation updated.');
    }

    public function destroy(Donation $donation)
    {
        $donation->delete();
        return redirect()->route('admin.donations.index')->with('success', 'Donation deleted.');
    }

    public function receipt(Donation $donation)
    {
        return Receipts::pdf($donation)->stream("receipt-{$donation->receipt_number}.pdf");
    }

    public function emailReceipt(Donation $donation)
    {
        abort_unless($donation->donor_email, 422, 'This donation has no email address.');
        return $this->sendReceipt($donation)
            ? back()->with('success', 'Receipt emailed to ' . $donation->donor_email . '.')
            : back()->with('error', 'The receipt could not be emailed.');
    }

    private function sendReceipt(Donation $donation): bool
    {
        return Notifier::send($donation->donor_email, new NoticeMail(
            subjectLine: "Thank you for your donation (receipt {$donation->receipt_number})",
            greeting: "Dear {$donation->donor_name},",
            paragraphs: ['Thank you for your generous donation to the Health Informatics Association of Botswana. Your receipt is attached.'],
            facts: array_filter(['Receipt number' => $donation->receipt_number, 'Amount' => $donation->currency . ' ' . number_format($donation->amount, 2), 'Purpose' => $donation->purpose]),
            pdfs: ["HIASWANA-receipt-{$donation->receipt_number}.pdf" => fn () => Receipts::pdf($donation)->output()],
            kind: 'donation_receipt',
        ));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'donor_name'        => ['required', 'string', 'max:255'],
            'donor_email'       => ['nullable', 'email', 'max:255'],
            'donor_phone'       => ['nullable', 'string', 'max:40'],
            'organisation'      => ['nullable', 'string', 'max:255'],
            'membership_number' => ['nullable', 'string', 'max:30'],
            'amount'            => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'payment_method'    => ['required', 'in:' . implode(',', array_keys(MembershipPayment::METHODS))],
            'reference'         => ['nullable', 'string', 'max:255'],
            'purpose'           => ['nullable', 'string', 'max:255'],
            'received_on'       => ['required', 'date', 'before_or_equal:today'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ]);

        $number = $data['membership_number'] ?? null;
        unset($data['membership_number']);
        $data['member_id'] = $number ? Member::where('membership_number', Member::normalizeNumber($number))->value('id') : null;

        return $data;
    }
}

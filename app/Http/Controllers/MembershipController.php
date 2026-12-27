<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MembershipPayment;
use App\Support\Notifier;
use App\Support\SpamGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function store(Request $request)
    {
        $noLinks = SpamGuard::noLinks();
        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:255', 'regex:' . SpamGuard::NAME_PATTERN],
            'surname'               => ['required', 'string', 'max:255', 'regex:' . SpamGuard::NAME_PATTERN],
            'identification_number' => ['required', 'string', 'max:100', 'regex:' . SpamGuard::ID_PATTERN],
            'nationality'           => ['required', 'string', 'max:100', 'regex:' . SpamGuard::NATIONALITY_PATTERN],
            'residential_address'   => ['required', 'string', 'max:500', $noLinks],
            'postal_address'        => ['nullable', 'string', 'max:500', $noLinks],
            'email'                 => ['required', 'email', 'max:255', 'unique:members,email', SpamGuard::notDisposable()],
            'phone'                 => ['required', 'string', 'max:30', 'regex:' . SpamGuard::PHONE_PATTERN],
            'organization'          => ['nullable', 'string', 'max:255', $noLinks],
            'category'              => ['required', 'in:Professional,Student,Associate,Institutional'],
            'motivation'            => ['nullable', 'string', 'max:1000', $noLinks],
            'payment_proof'         => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'payment_method'        => ['nullable', 'in:' . implode(',', array_keys(MembershipPayment::METHODS))],
            'payment_reference'     => ['nullable', 'string', 'max:255', $noLinks],
            'consent_privacy'       => ['accepted'],
            'consent_terms'         => ['accepted'],
        ], [
            'name.regex'                  => 'Please use letters only in your name.',
            'surname.regex'               => 'Please use letters only in your surname.',
            'nationality.regex'           => 'Please enter your nationality in words, e.g. Motswana.',
            'identification_number.regex' => 'Use only letters and numbers for your ID or passport number.',
            'phone.regex'                 => 'Enter a phone number with digits only, e.g. +267 71 234 567.',
        ]);

        // Bots: a filled-in hidden field or an instant submission is thanked and dropped,
        // so they cannot tell it did not work. A missing or stale form stamp asks for a resend.
        if ($reason = SpamGuard::check($request)) {
            SpamGuard::record($request, 'membership', $reason);
            if ($reason === 'expired') {
                return back()->withInput($request->except('payment_proof'))
                    ->withErrors(['form' => 'This form was open for too long or did not load fully. Please check your details and submit again.']);
            }

            return back()->with('success', 'Your membership application has been submitted. We will be in touch soon!');
        }

        $data['privacy_consent_at'] = now();
        $data['terms_consent_at'] = now();
        $data['consent_ip'] = $request->ip();

        $method    = $data['payment_method'] ?? null;
        $reference = $data['payment_reference'] ?? null;
        unset($data[SpamGuard::HONEYPOT], $data[SpamGuard::STAMP], $data['consent_privacy'], $data['consent_terms'], $data['payment_method'], $data['payment_reference']);

        if ($request->hasFile('payment_proof')) {
            $data['payment_proof'] = $request->file('payment_proof')->store('payment-proofs', 'public');
            $data['payment_status'] = 'pending_verification';
        }

        [$member, $payment] = DB::transaction(function () use ($data, $method, $reference) {
            $member = Member::create($data);
            $payment = null;

            // An uploaded receipt becomes a payment record for the admin to verify.
            if (! empty($data['payment_proof'])) {
                $payment = $member->payments()->create([
                    'source'         => 'website',
                    'amount'         => $member->annualFee(),
                    'currency'       => Member::feeCurrency(),
                    'payment_method' => $method,
                    'reference'      => $reference,
                    'payment_proof'  => $data['payment_proof'],
                    'paid_on'        => now()->toDateString(),
                    'status'         => 'pending',
                ]);
            }

            return [$member, $payment];
        });

        Notifier::applicationReceived($member);
        Notifier::adminNewApplication($member);
        if ($payment) {
            Notifier::adminNewPayment($payment, 'Proof of payment was uploaded with a new membership application.');
        }

        return back()->with('success', 'Your membership application has been submitted. We will be in touch soon!');
    }
}

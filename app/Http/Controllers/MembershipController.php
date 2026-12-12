<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MembershipPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'surname'               => ['required', 'string', 'max:255'],
            'identification_number' => ['required', 'string', 'max:100'],
            'nationality'           => ['required', 'string', 'max:100'],
            'residential_address'   => ['required', 'string', 'max:500'],
            'postal_address'        => ['nullable', 'string', 'max:500'],
            'email'                 => ['required', 'email', 'unique:members,email'],
            'phone'                 => ['required', 'string', 'max:30'],
            'organization'          => ['nullable', 'string', 'max:255'],
            'category'              => ['required', 'in:Professional,Student,Associate,Institutional'],
            'motivation'            => ['nullable', 'string', 'max:1000'],
            'payment_proof'         => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'payment_method'        => ['nullable', 'in:' . implode(',', array_keys(MembershipPayment::METHODS))],
            'payment_reference'     => ['nullable', 'string', 'max:255'],
            'consent_privacy'       => ['accepted'],
            'consent_terms'         => ['accepted'],
        ]);

        $data['privacy_consent_at'] = now();
        $data['terms_consent_at'] = now();
        $data['consent_ip'] = $request->ip();

        $method    = $data['payment_method'] ?? null;
        $reference = $data['payment_reference'] ?? null;
        unset($data['consent_privacy'], $data['consent_terms'], $data['payment_method'], $data['payment_reference']);

        if ($request->hasFile('payment_proof')) {
            $data['payment_proof'] = $request->file('payment_proof')->store('payment-proofs', 'public');
            $data['payment_status'] = 'pending_verification';
        }

        DB::transaction(function () use ($data, $method, $reference) {
            $member = Member::create($data);

            // An uploaded receipt becomes a payment record for the admin to verify.
            if (! empty($data['payment_proof'])) {
                $member->payments()->create([
                    'amount'         => $member->annualFee(),
                    'currency'       => Member::feeCurrency(),
                    'payment_method' => $method,
                    'reference'      => $reference,
                    'payment_proof'  => $data['payment_proof'],
                    'paid_on'        => now()->toDateString(),
                    'status'         => 'pending',
                ]);
            }
        });

        return back()->with('success', 'Your membership application has been submitted. We will be in touch soon!');
    }
}

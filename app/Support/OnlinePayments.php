<?php

namespace App\Support;

use App\Mail\NoticeMail;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipPayment;
use App\Models\OnlinePayment;
use Illuminate\Support\Facades\DB;

/**
 * Turns a confirmed PayGate transaction into a membership payment or a
 * donation. Safe to call more than once (return page and notify both do).
 */
class OnlinePayments
{
    public static function apply(OnlinePayment $online, array $result): OnlinePayment
    {
        $after = [];

        DB::transaction(function () use ($online, $result, &$after) {
            $online = OnlinePayment::whereKey($online->id)->lockForUpdate()->first();
            if (in_array($online->status, ['paid', 'declined', 'cancelled'], true)) {
                return; // already settled
            }

            $code   = (string) ($result['TRANSACTION_STATUS'] ?? '');
            $status = PayGate::STATUS[$code] ?? 'failed';

            $online->fill([
                'status'         => $status === 'paid' ? 'paid' : ($status === 'not_done' || $status === 'received' ? 'initiated' : $status),
                'transaction_id' => $result['TRANSACTION_ID'] ?? $online->transaction_id,
                'result_desc'    => $result['RESULT_DESC'] ?? null,
                'gateway_data'   => collect($result)->except(['CHECKSUM'])->all(),
                'completed_at'   => $status === 'paid' ? now() : $online->completed_at,
            ]);

            // Never trust an amount that differs from what we asked for.
            if ($status === 'paid' && isset($result['AMOUNT']) && (int) $result['AMOUNT'] !== (int) round($online->amount * 100)) {
                $online->status = 'failed';
                $online->result_desc = 'Amount mismatch: PayGate reported ' . $result['AMOUNT'] . ' cents';
            }
            $online->save();

            if ($online->status !== 'paid') {
                return;
            }

            if ($online->purpose === 'donation') {
                $donation = Donation::create([
                    'member_id'      => $online->member_id,
                    'donor_name'     => $online->payer_name,
                    'donor_email'    => $online->payer_email,
                    'amount'         => $online->amount,
                    'currency'       => $online->currency,
                    'payment_method' => 'online_gateway',
                    'source'         => 'online',
                    'reference'      => $online->transaction_id ?: $online->reference,
                    'purpose'        => 'Online donation',
                    'received_on'    => today(),
                    'receipt_number' => Receipts::nextNumber(),
                ]);
                $online->update(['donation_id' => $donation->id]);
                $after[] = fn () => Notifier::donationReceipt($donation);
                return;
            }

            $member = $online->member_id ? Member::find($online->member_id) : self::matchMember($online);
            if (! $member) {
                $after[] = fn () => self::alertUnmatched($online);
                return; // left for an admin to record against the right member
            }

            $payment = $member->payments()->create([
                'amount'         => $online->amount,
                'currency'       => $online->currency,
                'payment_method' => 'online_gateway',
                'source'         => 'online',
                'reference'      => 'PayGate ' . ($online->transaction_id ?: $online->pay_request_id),
                'paid_on'        => today(),
                'status'         => 'pending',
                'notes'          => 'Paid online; confirmed by PayGate (ref ' . $online->reference . ').',
            ]);
            $online->update(['member_id' => $member->id, 'membership_payment_id' => $payment->id]);

            if ($member->status === 'approved') {
                // Confirmed by the gateway, so it counts straight away.
                $member->applyVerifiedPayment($payment, null);
                $payment->refresh();
                $after[] = fn () => Notifier::paymentReceipt($payment->load('member'));
                $after[] = fn () => Notifier::adminNewPayment($payment, 'An online payment was received and recorded automatically. No action is needed.');
            } else {
                // Applicant not yet approved: the period starts when they are.
                $member->update(['payment_status' => 'pending_verification']);
                $after[] = fn () => Notifier::adminNewPayment($payment->load('member'), 'An applicant paid online. The payment is confirmed by PayGate; verify it when you approve the application.');
            }
        });

        foreach ($after as $send) {
            $send();
        }

        return $online->fresh();
    }

    public static function matchMember(OnlinePayment $online): ?Member
    {
        if ($online->membership_number) {
            $m = Member::where('membership_number', Member::normalizeNumber($online->membership_number))->first();
            if ($m) {
                return $m;
            }
        }

        return Member::whereRaw('lower(email) = ?', [strtolower((string) $online->payer_email)])
            ->whereIn('status', ['approved', 'pending'])
            ->orderByRaw("case when status = 'approved' then 0 else 1 end")
            ->latest('id')->first();
    }

    private static function alertUnmatched(OnlinePayment $online): void
    {
        if (! Notifier::enabled('email_admin_new_payment')) {
            return;
        }
        Notifier::send(Notifier::adminRecipients(), new NoticeMail(
            subjectLine: "Online payment needs matching: {$online->payer_name}",
            greeting: null,
            paragraphs: ['A membership fee was paid online, but no member matches the details the payer gave. Record it against the right member using "Record payment" on their page.'],
            facts: array_filter([
                'Payer'             => $online->payer_name,
                'Email'             => $online->payer_email,
                'Membership number' => $online->membership_number,
                'Amount'            => $online->currency . ' ' . number_format($online->amount, 2),
                'Reference'         => $online->reference,
            ]),
            button: ['Open payments', route('admin.payments.index')],
            kind: 'admin_unmatched_payment',
        ));
    }
}

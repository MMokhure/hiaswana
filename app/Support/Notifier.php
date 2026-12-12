<?php

namespace App\Support;

use App\Http\Controllers\Admin\MembershipDocumentController;
use App\Mail\NoticeMail;
use App\Models\Member;
use App\Models\MembershipPayment;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Automatic emails. Each one can be switched off under Site Settings →
 * Notifications, and a failed send is logged rather than breaking the page.
 */
class Notifier
{
    public static function enabled(string $key): bool
    {
        return setting($key, '1') === '1';
    }

    /** @return array<int,string> */
    public static function adminRecipients(): array
    {
        $list = setting('notify_admin_emails') ?: setting('contact_email');

        return collect(preg_split('/[\s,;]+/', (string) $list))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()->values()->all();
    }

    public static function send(string|array $to, Mailable $mail): bool
    {
        if (empty($to)) {
            return false;
        }
        try {
            Mail::to($to)->send($mail);
            return true;
        } catch (\Throwable $e) {
            Log::warning('Notification email failed', ['to' => $to, 'mail' => $mail::class, 'error' => $e->getMessage()]);
            \App\Models\EmailLog::record($to, $mail->subjectLine ?? $mail->subject ?? null, 'failed', $mail->kind ?? class_basename($mail), $e->getMessage());
            return false;
        }
    }

    // ── Applicants & members ────────────────────────────────────────────────

    public static function applicationReceived(Member $member): void
    {
        if (! self::enabled('email_application_received')) {
            return;
        }

        $fee = $member->annualFee();
        self::send($member->email, new NoticeMail(
            subjectLine: 'We received your HIASWANA membership application',
            greeting: "Dear {$member->name},",
            paragraphs: array_filter([
                'Thank you for applying to join the Health Informatics Association of Botswana. Your application has been received and will be reviewed by the secretariat.',
                $member->payment_proof
                    ? 'We have also received your proof of payment and will verify it during the review.'
                    : ($fee > 0 ? 'If you have not paid yet, the annual fee for your category is ' . Member::feeCurrency() . ' ' . number_format($fee, 2) . '. Payment details are on the membership page.' : null),
                'We will email you once a decision has been made.',
            ]),
            facts: ['Name' => $member->full_name, 'Category' => $member->category, 'Submitted' => $member->created_at->format('d F Y')],
            button: $member->payment_proof ? null : ['View payment options', url('/membership')],
            kind: 'application_received',
        ));
    }

    public static function approved(Member $member): void
    {
        if (! self::enabled('email_on_approval')) {
            return;
        }

        $no = $member->membership_number;
        $letter = \App\Models\Letter::confirmationFor($member);
        $sent = self::send($member->email, new NoticeMail(
            subjectLine: 'Welcome to HIASWANA: your membership is approved',
            greeting: "Dear {$member->name},",
            paragraphs: array_filter([
                'Congratulations! Your application has been approved and you are now a member of the Health Informatics Association of Botswana.',
                'Your membership card and confirmation of membership letter are attached. Anyone can confirm your membership by scanning the QR code on either document.',
                $member->isMembershipActive() ? null
                    : 'Your membership fees are not yet recorded as paid. Please pay the annual fee of ' . Member::feeCurrency() . ' ' . number_format($member->annualFee(), 2) . ' so your membership is in good standing.',
            ]),
            facts: array_filter([
                'Membership number' => $no,
                'Category'          => $member->category,
                'Valid until'       => $member->membership_expires_at?->format('d F Y'),
            ]),
            button: ['Verify my membership', $member->verificationUrl()],
            pdfs: [
                "HIASWANA-card-{$member->fileSafeNumber()}.pdf"         => fn () => MembershipDocumentController::cardPdf($member)->output(),
                "HIASWANA-confirmation-{$member->fileSafeNumber()}.pdf" => fn () => MembershipDocumentController::letterPdf($member, $letter)->output(),
            ],
            kind: 'approved',
        ));
        if ($sent) {
            $letter->recordEmail($member->email);
        }
    }

    public static function rejected(Member $member, ?string $reason): void
    {
        if (! self::enabled('email_on_rejection')) {
            return;
        }

        self::send($member->email, new NoticeMail(
            subjectLine: 'Your HIASWANA membership application',
            greeting: "Dear {$member->name},",
            paragraphs: array_filter([
                'Thank you for your interest in the Health Informatics Association of Botswana. After review, we are unable to approve your membership application at this time.',
                $reason ? "Reason: {$reason}" : null,
                'If you have questions or would like to discuss this, please contact us at ' . setting('contact_email', 'info@hiaswana.co.bw') . '.',
            ]),
            kind: 'rejected',
        ));
    }

    /** $force sends even when automatic receipts are switched off (an admin clicked "Email receipt"). */
    public static function paymentReceipt(MembershipPayment $payment, bool $force = false): bool
    {
        if ((! $force && ! self::enabled('email_payment_receipt')) || ! $payment->receipt_number) {
            return false;
        }

        $member = $payment->member;
        return self::send($member->email, new NoticeMail(
            subjectLine: "Receipt {$payment->receipt_number}: HIASWANA membership payment",
            greeting: "Dear {$member->name},",
            paragraphs: ['Thank you, your payment has been received and verified. Your receipt is attached.'],
            facts: array_filter([
                'Receipt number' => $payment->receipt_number,
                'Amount'         => $payment->currency . ' ' . number_format($payment->amount, 2),
                'Membership valid until' => $member->membership_expires_at?->format('d F Y'),
            ]),
            pdfs: ["HIASWANA-receipt-{$payment->receipt_number}.pdf" => fn () => Receipts::pdf($payment)->output()],
            kind: 'receipt',
        ));
    }

    public static function donationReceipt(\App\Models\Donation $donation, bool $force = false): bool
    {
        if ((! $force && ! self::enabled('email_payment_receipt')) || ! $donation->donor_email) {
            return false;
        }

        return self::send($donation->donor_email, new NoticeMail(
            subjectLine: "Thank you for your donation (receipt {$donation->receipt_number})",
            greeting: "Dear {$donation->donor_name},",
            paragraphs: ['Thank you for your generous donation to the Health Informatics Association of Botswana. Your receipt is attached.'],
            facts: array_filter([
                'Receipt number' => $donation->receipt_number,
                'Amount'         => $donation->currency . ' ' . number_format($donation->amount, 2),
                'Purpose'        => $donation->purpose,
            ]),
            pdfs: ["HIASWANA-receipt-{$donation->receipt_number}.pdf" => fn () => Receipts::pdf($donation)->output()],
            kind: 'donation_receipt',
        ));
    }

    // ── Admins ──────────────────────────────────────────────────────────────

    public static function adminNewApplication(Member $member): void
    {
        if (! self::enabled('email_admin_new_application')) {
            return;
        }

        self::send(self::adminRecipients(), new NoticeMail(
            subjectLine: "New membership application: {$member->full_name}",
            greeting: null,
            paragraphs: ['A new membership application has been submitted on the website.' . ($member->payment_proof ? ' Proof of payment was uploaded.' : '')],
            facts: array_filter([
                'Name'         => $member->full_name,
                'Category'     => $member->category,
                'Organisation' => $member->organization,
                'Email'        => $member->email,
            ]),
            button: ['Review application', route('admin.members.show', $member)],
            kind: 'admin_new_application',
        ));
    }

    public static function adminNewPayment(MembershipPayment $payment, string $note = 'A payment is waiting to be verified.'): void
    {
        if (! self::enabled('email_admin_new_payment')) {
            return;
        }

        $member = $payment->member;
        self::send(self::adminRecipients(), new NoticeMail(
            subjectLine: "Payment: {$member->full_name} ({$payment->currency} " . number_format($payment->amount, 2) . ')',
            greeting: null,
            paragraphs: [$note],
            facts: array_filter([
                'Member'    => $member->full_name,
                'Amount'    => $payment->currency . ' ' . number_format($payment->amount, 2),
                'Method'    => $payment->methodLabel(),
                'Reference' => $payment->reference,
                'Status'    => ucfirst($payment->status),
            ]),
            button: ['Open payments', route('admin.payments.index', ['status' => $payment->status])],
            kind: 'admin_new_payment',
        ));
    }
}

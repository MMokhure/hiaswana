<?php

namespace App\Mail;

use App\Http\Controllers\Admin\MembershipDocumentController;
use App\Models\Member;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class MembershipDocumentsMail extends Mailable
{
    public function __construct(public Member $member) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your HIASWANA membership card and confirmation letter');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.membership-documents');
    }

    public function attachments(): array
    {
        $no = $this->member->membership_number;

        return [
            Attachment::fromData(fn () => MembershipDocumentController::cardPdf($this->member)->output(), "HIASWANA-card-{$no}.pdf")
                ->withMime('application/pdf'),
            Attachment::fromData(fn () => MembershipDocumentController::letterPdf($this->member)->output(), "HIASWANA-confirmation-{$no}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}

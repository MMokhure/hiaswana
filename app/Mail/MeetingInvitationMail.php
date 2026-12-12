<?php

namespace App\Mail;

use App\Models\MeetingInvitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class MeetingInvitationMail extends Mailable
{
    public function __construct(public MeetingInvitation $invitation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Invitation: ' . $this->invitation->meeting->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.meeting-invitation', with: ['meeting' => $this->invitation->meeting]);
    }
}

<?php

namespace App\Mail;

use App\Models\MeetingInvitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RsvpConfirmationMail extends Mailable
{
    public function __construct(public MeetingInvitation $invitation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirmed: ' . $this->invitation->meeting->title . ' (entry pass)');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rsvp-confirmation', with: ['meeting' => $this->invitation->meeting]);
    }
}

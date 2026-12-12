<?php

namespace App\Mail;

use App\Models\Broadcast;
use App\Models\Member;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BroadcastMail extends Mailable
{
    public function __construct(public string $subjectLine, public string $bodyText, public Member $member) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: Broadcast::personalise($this->subjectLine, $this->member));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.broadcast', with: [
            'body' => Broadcast::personalise($this->bodyText, $this->member),
        ]);
    }
}

<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An email written by an admin in the portal (Email → Compose, or "Email member"). */
class ComposedMail extends Mailable
{
    public string $logSource = 'compose';

    /**
     * @param array<int,array{name:string,data:string,mime:?string}> $files
     */
    public function __construct(
        public string $subjectLine,
        public string $body,
        public array $files = [],
        public ?string $replyToAddress = null,
        public ?string $replyToName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            replyTo: $this->replyToAddress ? [new Address($this->replyToAddress, $this->replyToName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.composed');
    }

    public function attachments(): array
    {
        return collect($this->files)->map(function ($f) {
            $data = $f['data'];
            $a = Attachment::fromData(fn () => $data, $f['name']);
            return $f['mime'] ? $a->withMime($f['mime']) : $a;
        })->all();
    }
}

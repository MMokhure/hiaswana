<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A plain branded notification: greeting, paragraphs, optional facts table,
 * optional button and PDF attachments. Used for the automatic emails.
 */
class NoticeMail extends Mailable
{
    /**
     * @param array<int,string>        $paragraphs
     * @param array<string,string>     $facts      label => value
     * @param array{0:string,1:string}|null $button [label, url]
     * @param array<string,\Closure>   $pdfs       filename => fn () => pdf bytes
     */
    public function __construct(
        public string $subjectLine,
        public ?string $greeting,
        public array $paragraphs,
        public array $facts = [],
        public ?array $button = null,
        public array $pdfs = [],
        public string $kind = 'notice',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notice');
    }

    public function attachments(): array
    {
        return collect($this->pdfs)
            ->map(fn (\Closure $make, string $name) => Attachment::fromData($make, $name)->withMime('application/pdf'))
            ->values()->all();
    }
}

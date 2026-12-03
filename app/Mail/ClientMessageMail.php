<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email to a client (MVP 14): staff-written subject and text, with an
 * optional PDF attached. Sent immediately (no queue on shared hosting).
 */
class ClientMessageMail extends Mailable
{
    use Queueable;

    /** @param array{name: string, content: string}|null $pdf */
    public function __construct(
        public string $mailSubject,
        public string $text,
        public ?array $pdf = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.client-message', text: 'emails.client-message-text');
    }

    public function attachments(): array
    {
        return $this->pdf
            ? [Attachment::fromData(fn () => $this->pdf['content'], $this->pdf['name'])->withMime('application/pdf')]
            : [];
    }
}

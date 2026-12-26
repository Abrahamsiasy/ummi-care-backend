<?php

namespace App\Mail;

use App\Models\MailboxMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MailboxComposeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public MailboxMessage $mailboxMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailboxMessage->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.mailbox-compose',
        );
    }
}

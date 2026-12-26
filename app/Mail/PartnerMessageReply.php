<?php

namespace App\Mail;

use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PartnerMessageReply extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ContactMessage $contactMessage,
        public ContactMessageReply $reply,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('landing.mail_reply_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.partner-message-reply',
        );
    }
}

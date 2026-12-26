<?php

namespace App\Services;

use App\Mail\MailboxComposeMail;
use App\Mail\PartnerMessageReceived;
use App\Mail\PartnerMessageReply;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\MailboxMessage;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class ContactInboxService
{
    public function __construct(private MailSettingsService $mail) {}

    public function notifyAdmin(ContactMessage $message): void
    {
        $to = $this->mail->notifyAddress();

        if ($to === '' || ! $this->mail->canSend()) {
            $message->forceFill([
                'notify_status' => 'skipped',
                'notify_error' => $to === '' ? __('landing.mail_skip_no_recipient') : __('landing.mail_skip_not_configured'),
                'notified_at' => null,
            ])->save();

            return;
        }

        try {
            Mail::to($to)->send(new PartnerMessageReceived($message));

            $message->forceFill([
                'notify_status' => 'sent',
                'notify_error' => null,
                'notified_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            report($e);

            $message->forceFill([
                'notify_status' => 'failed',
                'notify_error' => $e->getMessage(),
                'notified_at' => null,
            ])->save();
        }
    }

    public function reply(ContactMessage $message, User $user, string $body): ContactMessageReply
    {
        $reply = $message->replies()->create([
            'user_id' => $user->id,
            'body' => app(HtmlContent::class)->sanitize($body),
            'status' => 'pending',
        ]);

        if (! $this->mail->canSend()) {
            $reply->forceFill([
                'status' => 'failed',
                'error' => __('landing.mail_skip_not_configured'),
            ])->save();

            return $reply;
        }

        try {
            Mail::to($message->email, $message->name)->send(new PartnerMessageReply($message, $reply));

            $reply->forceFill([
                'status' => 'sent',
                'error' => null,
                'sent_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            report($e);

            $reply->forceFill([
                'status' => 'failed',
                'error' => $e->getMessage(),
            ])->save();
        }

        return $reply;
    }

    /**
     * @param  array{to_email: string, to_name?: string|null, subject: string, body: string}  $data
     */
    public function compose(User $user, array $data): MailboxMessage
    {
        $message = MailboxMessage::query()->create([
            'user_id' => $user->id,
            'to_email' => $data['to_email'],
            'to_name' => $data['to_name'] ?? null,
            'subject' => $data['subject'],
            'body' => app(HtmlContent::class)->sanitize($data['body']),
            'status' => 'pending',
        ]);

        if (! $this->mail->canSend()) {
            $message->forceFill([
                'status' => 'failed',
                'error' => __('landing.mail_skip_not_configured'),
            ])->save();

            return $message;
        }

        try {
            $recipient = filled($message->to_name)
                ? Mail::to($message->to_email, $message->to_name)
                : Mail::to($message->to_email);

            $recipient->send(new MailboxComposeMail($message));

            $message->forceFill([
                'status' => 'sent',
                'error' => null,
                'sent_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            report($e);

            $message->forceFill([
                'status' => 'failed',
                'error' => $e->getMessage(),
            ])->save();
        }

        return $message;
    }
}

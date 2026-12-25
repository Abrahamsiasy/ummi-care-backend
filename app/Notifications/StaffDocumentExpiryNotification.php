<?php

namespace App\Notifications;

use App\Models\StaffDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffDocumentExpiryNotification extends Notification
{
    use Queueable;

    public function __construct(
        public StaffDocument $document,
        public string $alertKey,
        public int $days,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('staff.expiry_mail_subject'))
            ->line(__('staff.expiry_mail_body'))
            ->action(__('staff.open_dashboard'), url('/dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'alert_key' => $this->alertKey,
            'staff_document_id' => $this->document->id,
            'days' => $this->days,
            'message' => __('staff.expiry_notice', ['days' => $this->days]),
        ];
    }
}

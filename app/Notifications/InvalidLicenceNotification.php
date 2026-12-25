<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InvalidLicenceNotification extends Notification
{
    use Queueable;

    public function __construct(
        public User $midwife,
        public string $alertKey,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'alert_key' => $this->alertKey,
            'user_id' => $this->midwife->id,
            'message' => __('staff.invalid_licence_notice', ['name' => $this->midwife->displayName()]),
        ];
    }
}

<?php

namespace App\Notifications;

use App\Models\Baby;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BabyWeightDroppedNotification extends Notification
{
    use Queueable;

    public function __construct(public Baby $baby, public string $previousDate) {}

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
            'baby_id' => $this->baby->id,
            'message' => __('babies.weight_dropped', ['date' => $this->previousDate]),
        ];
    }
}

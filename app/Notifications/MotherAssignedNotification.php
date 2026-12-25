<?php

namespace App\Notifications;

use App\Models\Mother;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MotherAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public Mother $mother) {}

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
            'mother_id' => $this->mother->id,
            'message' => __('mothers.assigned_notice', ['number' => $this->mother->mother_number ?? __('mothers.pending_number')]),
        ];
    }
}

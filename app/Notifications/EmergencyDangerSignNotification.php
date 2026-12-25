<?php

namespace App\Notifications;

use App\Models\Mother;
use App\Models\Visit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EmergencyDangerSignNotification extends Notification
{
    use Queueable;

    public function __construct(public Visit $visit, public Mother $mother) {}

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
            'visit_id' => $this->visit->id,
            'mother_id' => $this->mother->id,
            'message' => __('visits.emergency_notice', ['number' => $this->mother->mother_number ?? __('mothers.pending_number')]),
        ];
    }
}

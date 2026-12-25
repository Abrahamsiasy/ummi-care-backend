<?php

namespace App\Notifications;

use App\Models\MissedVisitFollowup;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MissedVisitFollowupNotification extends Notification
{
    use Queueable;

    public function __construct(public MissedVisitFollowup $followup) {}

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
            'followup_id' => $this->followup->id,
            'mother_id' => $this->followup->mother_id,
            'message' => __('visits.missed_followup_notice', [
                'number' => $this->followup->mother?->mother_number ?? __('mothers.pending_number'),
            ]),
        ];
    }
}

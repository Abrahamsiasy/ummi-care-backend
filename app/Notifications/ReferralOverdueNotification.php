<?php

namespace App\Notifications;

use App\Models\Referral;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReferralOverdueNotification extends Notification
{
    use Queueable;

    public function __construct(public Referral $referral) {}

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
            'referral_id' => $this->referral->id,
            'mother_id' => $this->referral->mother_id,
            'message' => __('visits.referral_overdue_notice', [
                'number' => $this->referral->mother?->mother_number ?? __('mothers.pending_number'),
            ]),
        ];
    }
}

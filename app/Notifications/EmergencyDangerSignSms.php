<?php

namespace App\Notifications;

use App\Models\Mother;
use App\Models\Visit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EmergencyDangerSignSms extends Notification
{
    use Queueable;

    public function __construct(public Visit $visit, public Mother $mother) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['sms'];
    }

    public function toSms(object $notifiable): string
    {
        $number = $this->mother->mother_number ?? __('mothers.pending_number');

        return 'Ummi Care: emergency sign recorded for mother '.$number.'. Please open the app.';
    }
}

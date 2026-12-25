<?php

namespace App\Notifications\Channels;

use App\Contracts\SmsGateway;
use App\Support\Phone;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class SmsChannel
{
    public function __construct(private SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $to = $notifiable->routeNotificationFor('sms', $notification) ?? $notifiable->phone ?? null;
        $e164 = Phone::normalise(is_string($to) ? $to : null);
        if ($e164 === null) {
            return;
        }

        $text = (string) $notification->toSms($notifiable);
        if ($text === '') {
            return;
        }

        $this->gateway->send($e164, $text, (string) Str::uuid());
    }
}

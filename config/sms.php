<?php

use App\Sms\Gateways\FakeSmsGateway;
use App\Sms\Gateways\LogSmsGateway;

return [
    'driver' => env('SMS_DRIVER', 'log'),

    'drivers' => [
        'log' => [
            'class' => LogSmsGateway::class,
            'secret' => env('SMS_LOG_SECRET', 'local-sms-secret'),
            'sender' => env('SMS_LOG_SENDER', 'UmmiCare'),
        ],
        'fake' => [
            'class' => FakeSmsGateway::class,
            'secret' => env('SMS_FAKE_SECRET', 'testing-sms-secret'),
            'sender' => env('SMS_FAKE_SENDER', 'UmmiCare'),
        ],
    ],
];

<?php

namespace App\Sms;

class InboundSms
{
    public function __construct(
        public string $fromE164,
        public string $text,
    ) {}
}

<?php

namespace App\Sms;

class SmsSendResult
{
    public function __construct(
        public bool $accepted,
        public ?string $providerMessageId = null,
        public ?int $parts = null,
        public ?string $cost = null,
        public ?string $currency = null,
        public ?string $errorCode = null,
    ) {}

    public static function accepted(?string $providerMessageId = null, ?int $parts = null, ?string $cost = null, ?string $currency = null): self
    {
        return new self(true, $providerMessageId, $parts, $cost, $currency);
    }

    public static function failed(?string $errorCode = null): self
    {
        return new self(false, errorCode: $errorCode);
    }
}

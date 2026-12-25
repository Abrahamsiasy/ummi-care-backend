<?php

namespace App\Sms;

class SmsReceipt
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public string $providerStatus,
        public array $rawPayload,
        public ?string $providerMessageId = null,
        public ?string $reference = null,
        public bool $delivered = false,
        public bool $failed = false,
    ) {}
}

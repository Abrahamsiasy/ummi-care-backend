<?php

namespace App\Jobs;

use App\Services\SmsInboundService;
use App\Sms\InboundSms;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessSmsInboundMessage implements ShouldQueue
{
    use Queueable;

    public function __construct(public InboundSms $inbound) {}

    public function handle(SmsInboundService $inbound): void
    {
        $inbound->handle($this->inbound);
    }
}

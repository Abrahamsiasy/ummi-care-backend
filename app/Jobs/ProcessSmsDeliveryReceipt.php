<?php

namespace App\Jobs;

use App\Services\SmsDispatchService;
use App\Sms\SmsReceipt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessSmsDeliveryReceipt implements ShouldQueue
{
    use Queueable;

    public function __construct(public SmsReceipt $receipt) {}

    public function handle(SmsDispatchService $dispatch): void
    {
        $dispatch->applyReceipt($this->receipt);
    }
}

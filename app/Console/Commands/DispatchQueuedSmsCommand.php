<?php

namespace App\Console\Commands;

use App\Services\SmsDispatchService;
use Illuminate\Console\Command;

class DispatchQueuedSmsCommand extends Command
{
    protected $signature = 'sms:dispatch';

    protected $description = 'Send queued SMS messages whose scheduled time has passed';

    public function handle(SmsDispatchService $dispatch): int
    {
        $sent = $dispatch->dispatchDue();
        $this->info('SMS messages sent: '.$sent);

        return self::SUCCESS;
    }
}

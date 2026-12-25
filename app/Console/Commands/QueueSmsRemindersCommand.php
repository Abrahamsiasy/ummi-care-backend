<?php

namespace App\Console\Commands;

use App\Services\SmsService;
use Illuminate\Console\Command;

class QueueSmsRemindersCommand extends Command
{
    protected $signature = 'sms:queue-reminders';

    protected $description = 'Queue visit, vaccine and delivery reminders for today';

    public function handle(SmsService $sms): int
    {
        $created = $sms->queueRemindersForToday();
        $this->info('SMS reminders queued: '.$created);

        return self::SUCCESS;
    }
}

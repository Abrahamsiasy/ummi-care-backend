<?php

namespace App\Console\Commands;

use App\Services\Settings;
use App\Services\SmsService;
use App\Support\Today;
use Illuminate\Console\Command;

class QueueWeeklyTipsCommand extends Command
{
    protected $signature = 'sms:queue-weekly-tips';

    protected $description = 'Queue weekly tips for pregnant mothers and mothers of living babies';

    public function handle(SmsService $sms): int
    {
        $day = strtolower((string) Settings::get('sms.weekly_tip_day', 'monday'));
        if (strtolower(Today::date()->englishDayOfWeek) !== $day) {
            $this->info('Weekly tips are not scheduled for today.');

            return self::SUCCESS;
        }

        $created = $sms->queueWeeklyTips();
        $this->info('Weekly tips queued: '.$created);

        return self::SUCCESS;
    }
}

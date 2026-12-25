<?php

namespace App\Console\Commands;

use App\Services\ScheduleService;
use Illuminate\Console\Command;

class RefreshScheduleStatusesCommand extends Command
{
    protected $signature = 'schedule:refresh-statuses';

    protected $description = 'Move schedule items to due or missed using today in Africa/Juba';

    public function handle(ScheduleService $schedules): int
    {
        $moved = $schedules->refreshStatuses();
        $this->info('Schedule statuses refreshed: '.$moved);

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\ScheduleService;
use Illuminate\Console\Command;

class GeneratePendingSchedulesCommand extends Command
{
    protected $signature = 'schedule:generate-pending';

    protected $description = 'Retry schedule generation for pending pregnancies and babies';

    public function handle(ScheduleService $schedules): int
    {
        $count = $schedules->generatePending();
        $this->info('Pending schedules retried: '.$count);

        return self::SUCCESS;
    }
}

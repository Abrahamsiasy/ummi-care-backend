<?php

namespace App\Console\Commands;

use App\Models\Facility;
use App\Models\ScheduleTemplate;
use App\Services\ScheduleService;
use Illuminate\Console\Command;

class ApplyScheduleTemplateCommand extends Command
{
    protected $signature = 'schedule:apply-template {template_id} {--dry-run : Print counts without saving}';

    protected $description = 'Move existing upcoming schedule items to a new template version';

    public function handle(ScheduleService $schedules): int
    {
        $template = ScheduleTemplate::query()->findOrFail((int) $this->argument('template_id'));
        $dryRun = (bool) $this->option('dry-run');
        $result = $schedules->applyTemplate($template, $dryRun);

        foreach ($result['clinics'] as $clinicId => $count) {
            $name = Facility::query()->whereKey($clinicId)->value('name') ?? ('#'.$clinicId);
            $this->line($name.': '.$count);
        }

        $this->info(($dryRun ? 'Dry run. ' : '').'Upcoming items to replace: '.$result['changed']);

        return self::SUCCESS;
    }
}

<?php

namespace App\Jobs;

use App\Models\ScheduleTemplate;
use App\Services\ScheduleService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ApplyScheduleTemplateJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $templateId) {}

    public function handle(ScheduleService $schedules): void
    {
        $template = ScheduleTemplate::query()->find($this->templateId);
        if (! $template) {
            return;
        }

        $schedules->applyTemplate($template, false);
    }
}

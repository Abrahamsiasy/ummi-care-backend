<?php

namespace App\Services\Mothers;

use App\Models\Mother;
use App\Models\Pregnancy;

/**
 * Stubs for modules 6 and 8. Those modules replace these no-ops.
 */
class LaterModuleHooks
{
    public function cancelOpenScheduleItems(Mother $mother, string $reason): void
    {
        // Module 6 cancels open schedule items.
    }

    public function cancelQueuedSms(Mother $mother): void
    {
        // Module 8 cancels queued SMS.
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function previewSchedule(Pregnancy $pregnancy): array
    {
        // Module 6 returns the first visits preview.
        return [];
    }
}

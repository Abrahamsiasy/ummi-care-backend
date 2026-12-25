<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Visit payload for schedule matching. Module 7 adds the Visit model and table.
 */
readonly class ScheduleVisit
{
    public function __construct(
        public string $subjectType,
        public int $subjectId,
        public string $visitType,
        public CarbonImmutable $visitDate,
        public ?int $scheduleItemId = null,
        public ?int $id = null,
    ) {}
}

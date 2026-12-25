<?php

namespace App\Models;

use Database\Factories\MissedVisitReasonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MissedVisitReason extends Lookup
{
    /** @use HasFactory<MissedVisitReasonFactory> */
    use HasFactory;

    protected $table = 'missed_visit_reasons';

    public static function isClinical(): bool
    {
        return false;
    }

    protected function extraCasts(): array
    {
        return [];
    }
}

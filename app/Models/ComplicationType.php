<?php

namespace App\Models;

use App\Enums\ComplicationAppliesTo;
use App\Enums\Severity;
use Database\Factories\ComplicationTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ComplicationType extends Lookup
{
    /** @use HasFactory<ComplicationTypeFactory> */
    use HasFactory;

    protected $table = 'complication_types';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'applies_to' => ComplicationAppliesTo::class,
            'default_severity' => Severity::class,
        ];
    }
}

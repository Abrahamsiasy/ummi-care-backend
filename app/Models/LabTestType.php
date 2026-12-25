<?php

namespace App\Models;

use App\Enums\LabResultType;
use App\Enums\PersonAppliesTo;
use Database\Factories\LabTestTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LabTestType extends Lookup
{
    /** @use HasFactory<LabTestTypeFactory> */
    use HasFactory;

    protected $table = 'lab_test_types';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'result_type' => LabResultType::class,
            'options' => 'array',
            'is_sensitive' => 'boolean',
            'applies_to' => PersonAppliesTo::class,
        ];
    }
}

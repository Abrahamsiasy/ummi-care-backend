<?php

namespace App\Models;

use App\Enums\ConditionCategory;
use App\Enums\PersonAppliesTo;
use Database\Factories\ConditionTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConditionType extends Lookup
{
    /** @use HasFactory<ConditionTypeFactory> */
    use HasFactory;

    protected $table = 'condition_types';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'category' => ConditionCategory::class,
            'applies_to' => PersonAppliesTo::class,
            'is_sensitive' => 'boolean',
        ];
    }
}

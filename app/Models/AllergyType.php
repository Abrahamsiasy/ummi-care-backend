<?php

namespace App\Models;

use App\Enums\AllergyCategory;
use Database\Factories\AllergyTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AllergyType extends Lookup
{
    /** @use HasFactory<AllergyTypeFactory> */
    use HasFactory;

    protected $table = 'allergy_types';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'category' => AllergyCategory::class,
        ];
    }
}

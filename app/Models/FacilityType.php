<?php

namespace App\Models;

use Database\Factories\FacilityTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FacilityType extends Lookup
{
    /** @use HasFactory<FacilityTypeFactory> */
    use HasFactory;

    protected $table = 'facility_types';

    public static function isClinical(): bool
    {
        return false;
    }

    protected function extraCasts(): array
    {
        return [];
    }
}

<?php

namespace App\Models;

use App\Enums\VaccineAppliesTo;
use Database\Factories\VaccineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vaccine extends Lookup
{
    /** @use HasFactory<VaccineFactory> */
    use HasFactory;

    protected $table = 'vaccines';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'applies_to' => VaccineAppliesTo::class,
        ];
    }
}

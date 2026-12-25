<?php

namespace App\Models;

use Database\Factories\StaffCadreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StaffCadre extends Lookup
{
    /** @use HasFactory<StaffCadreFactory> */
    use HasFactory;

    protected $table = 'staff_cadres';

    public static function isClinical(): bool
    {
        return false;
    }

    protected function extraCasts(): array
    {
        return [];
    }
}

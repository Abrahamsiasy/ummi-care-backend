<?php

namespace App\Models;

use Database\Factories\ServiceTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ServiceType extends Lookup
{
    /** @use HasFactory<ServiceTypeFactory> */
    use HasFactory;

    protected $table = 'service_types';

    public static function isClinical(): bool
    {
        return false;
    }

    protected function extraCasts(): array
    {
        return [];
    }
}

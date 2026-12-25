<?php

namespace App\Models;

use App\Enums\BabySex;
use App\Enums\GrowthIndicator;
use Illuminate\Database\Eloquent\Model;

class GrowthStandard extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'indicator' => GrowthIndicator::class,
            'sex' => BabySex::class,
            'length_cm' => 'decimal:1',
            'l' => 'float',
            'm' => 'float',
            's' => 'float',
        ];
    }
}

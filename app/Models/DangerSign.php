<?php

namespace App\Models;

use App\Enums\DangerSignAppliesTo;
use App\Enums\Urgency;
use Database\Factories\DangerSignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DangerSign extends Lookup
{
    /** @use HasFactory<DangerSignFactory> */
    use HasFactory;

    protected $table = 'danger_signs';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'applies_to' => DangerSignAppliesTo::class,
            'suggests_referral' => 'boolean',
            'urgency' => Urgency::class,
        ];
    }
}

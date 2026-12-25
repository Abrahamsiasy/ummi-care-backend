<?php

namespace App\Models;

use App\Enums\IllnessAppliesTo;
use Database\Factories\IllnessTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IllnessType extends Lookup
{
    /** @use HasFactory<IllnessTypeFactory> */
    use HasFactory;

    protected $table = 'illness_types';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'applies_to' => IllnessAppliesTo::class,
            'suggests_referral' => 'boolean',
        ];
    }
}

<?php

namespace App\Models;

use Database\Factories\RiskFactorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RiskFactor extends Lookup
{
    /** @use HasFactory<RiskFactorFactory> */
    use HasFactory;

    protected $table = 'risk_factors';

    public static function isClinical(): bool
    {
        return true;
    }

    protected function extraCasts(): array
    {
        return [
            'rule_params' => 'array',
            'makes_high_risk' => 'boolean',
        ];
    }
}

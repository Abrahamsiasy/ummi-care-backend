<?php

namespace App\Models;

use App\Enums\RiskSource;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\MotherRiskFactorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MotherRiskFactor extends Model
{
    /** @use HasFactory<MotherRiskFactorFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'source' => RiskSource::class,
        ];
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    public function factor(): BelongsTo
    {
        return $this->belongsTo(RiskFactor::class, 'risk_factor_id');
    }
}

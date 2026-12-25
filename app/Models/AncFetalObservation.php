<?php

namespace App\Models;

use App\Enums\FetalPresentation;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\AncFetalObservationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AncFetalObservation extends Model
{
    /** @use HasFactory<AncFetalObservationFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'presentation' => FetalPresentation::class,
            'movement_felt' => 'boolean',
        ];
    }

    public function ancDetail(): BelongsTo
    {
        return $this->belongsTo(AncDetail::class);
    }
}

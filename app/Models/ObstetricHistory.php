<?php

namespace App\Models;

use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\ObstetricHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObstetricHistory extends Model
{
    /** @use HasFactory<ObstetricHistoryFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'had_heavy_bleeding_after_birth' => 'boolean',
            'had_preeclampsia' => 'boolean',
            'last_delivery_date' => 'date',
        ];
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }
}

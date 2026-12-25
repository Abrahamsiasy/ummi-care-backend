<?php

namespace App\Models;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\ConsentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consent extends Model
{
    /** @use HasFactory<ConsentFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'consent_type' => ConsentType::class,
            'method' => ConsentMethod::class,
            'granted' => 'boolean',
            'recorded_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function text(): BelongsTo
    {
        return $this->belongsTo(ConsentText::class, 'consent_text_id');
    }
}

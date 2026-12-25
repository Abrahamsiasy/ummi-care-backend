<?php

namespace App\Models;

use App\Enums\FeedingType;
use App\Enums\Jaundice;
use App\Enums\UmbilicalCord;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\BabyCheckupDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BabyCheckupDetail extends Model
{
    /** @use HasFactory<BabyCheckupDetailFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'temperature_c' => 'decimal:1',
            'feeding_type' => FeedingType::class,
            'umbilical_cord' => UmbilicalCord::class,
            'jaundice' => Jaundice::class,
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }
}

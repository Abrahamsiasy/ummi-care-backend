<?php

namespace App\Models;

use App\Enums\AttendantType;
use App\Enums\DeliveryInfoSource;
use App\Enums\DeliveryMode;
use App\Enums\DeliveryPlaceType;
use App\Enums\MotherDeliveryOutcome;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\DeliveryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    /** @use HasFactory<DeliveryFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    /** @var list<string> */
    public array $warnings = [];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'place_type' => DeliveryPlaceType::class,
            'attendant_type' => AttendantType::class,
            'delivery_mode' => DeliveryMode::class,
            'labour_duration_hours' => 'decimal:1',
            'placenta_complete' => 'boolean',
            'mother_outcome' => MotherDeliveryOutcome::class,
            'mother_death_date' => 'date',
            'source' => DeliveryInfoSource::class,
            'recorded_late' => 'boolean',
        ];
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function attendedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attended_by_user_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function babies(): HasMany
    {
        return $this->hasMany(Baby::class)->orderBy('birth_order');
    }
}

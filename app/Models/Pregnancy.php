<?php

namespace App\Models;

use App\Enums\EddMethod;
use App\Enums\PlannedDeliveryPlace;
use App\Enums\PregnancyEndReason;
use App\Enums\PregnancyStatus;
use App\Enums\RiskLevel;
use App\Enums\RiskSource;
use App\Enums\ScheduleGenerationStatus;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\PregnancyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pregnancy extends Model
{
    /** @use HasFactory<PregnancyFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'lmp_date' => 'date',
            'edd_date' => 'date',
            'outcome_date' => 'date',
            'lmp_certain' => 'boolean',
            'edd_method' => EddMethod::class,
            'planned_delivery_place' => PlannedDeliveryPlace::class,
            'risk_level' => RiskLevel::class,
            'risk_source' => RiskSource::class,
            'status' => PregnancyStatus::class,
            'ended_reason' => PregnancyEndReason::class,
            'risk_reviewed_at' => 'datetime',
            'schedule_status' => ScheduleGenerationStatus::class,
        ];
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function riskFactors(): HasMany
    {
        return $this->hasMany(MotherRiskFactor::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function babies(): HasMany
    {
        return $this->hasMany(Baby::class, 'mother_id', 'mother_id');
    }

    public function scheduleItems(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function scheduleTemplate(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'schedule_template_id');
    }

    /**
     * @return array{weeks: int, days: int, label: string}
     */
    public function gestationalAgeToday(): array
    {
        $start = $this->edd_date->copy()->subDays(280);
        $days = $start->diffInDays(now()->startOfDay(), false);
        $days = max(0, (int) $days);
        $weeks = intdiv($days, 7);
        $remain = $days % 7;

        return [
            'weeks' => $weeks,
            'days' => $remain,
            'label' => $weeks.' weeks '.$remain.' days',
        ];
    }
}

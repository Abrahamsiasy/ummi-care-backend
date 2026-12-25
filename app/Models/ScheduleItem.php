<?php

namespace App\Models;

use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleCancelReason;
use App\Enums\ScheduleCompletedBy;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleItemStatus;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\ScheduleItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ScheduleItem extends Model
{
    /** @use HasFactory<ScheduleItemFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'applies_to' => ScheduleAppliesTo::class,
            'event_type' => ScheduleEventType::class,
            'condition' => ScheduleCondition::class,
            'send_reminder' => 'boolean',
            'anchor_date' => 'date',
            'due_date' => 'date',
            'window_start' => 'date',
            'window_end' => 'date',
            'original_due_date' => 'date',
            'is_manual' => 'boolean',
            'status' => ScheduleItemStatus::class,
            'status_changed_at' => 'datetime',
            'completed_by' => ScheduleCompletedBy::class,
            'completed_on' => 'date',
            'completed_late' => 'boolean',
            'missed_on' => 'date',
            'cancel_reason' => ScheduleCancelReason::class,
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ScheduleItemStatus::Upcoming,
            ScheduleItemStatus::Due,
            ScheduleItemStatus::Missed,
        ]);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('mother', fn (Builder $mother) => $mother->visibleTo($user));
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'schedule_template_id');
    }

    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplateItem::class, 'schedule_template_item_id');
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
    }

    public function vaccination(): BelongsTo
    {
        return $this->belongsTo(Vaccination::class, 'completed_vaccination_id');
    }

    public function completedVisit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'completed_visit_id');
    }

    public function followup(): HasOne
    {
        return $this->hasOne(MissedVisitFollowup::class);
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }
}

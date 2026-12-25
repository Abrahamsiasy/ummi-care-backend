<?php

namespace App\Models;

use App\Enums\SyncConflictStatus;
use Database\Factories\SyncConflictFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncConflict extends Model
{
    /** @use HasFactory<SyncConflictFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'client_values' => 'encrypted:array',
            'server_values' => 'encrypted:array',
            'status' => SyncConflictStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $inner) use ($user): void {
            $inner->whereIn('record_uuid', Mother::query()->visibleTo($user)->select('uuid'))
                ->orWhereIn('record_uuid', Baby::query()->visibleTo($user)->select('uuid'))
                ->orWhereIn('record_uuid', Visit::query()->visibleTo($user)->select('uuid'))
                ->orWhereIn('record_uuid', Pregnancy::query()->whereHas('mother', fn (Builder $mother) => $mother->visibleTo($user))->select('uuid'))
                ->orWhereIn('record_uuid', ObstetricHistory::query()->whereHas('mother', fn (Builder $mother) => $mother->visibleTo($user))->select('uuid'))
                ->orWhereIn('record_uuid', Referral::query()->visibleTo($user)->select('uuid'))
                ->orWhereIn('record_uuid', ScheduleItem::query()->visibleTo($user)->select('uuid'))
                ->orWhereIn('record_uuid', HealthCondition::query()->where(function (Builder $row) use ($user): void {
                    $row->whereHasMorph('subject', [Mother::class], fn (Builder $mother) => $mother->visibleTo($user))
                        ->orWhereHasMorph('subject', [Baby::class], fn (Builder $baby) => $baby->visibleTo($user));
                })->select('uuid'))
                ->orWhereIn('record_uuid', Allergy::query()->where(function (Builder $row) use ($user): void {
                    $row->whereHasMorph('subject', [Mother::class], fn (Builder $mother) => $mother->visibleTo($user))
                        ->orWhereHasMorph('subject', [Baby::class], fn (Builder $baby) => $baby->visibleTo($user));
                })->select('uuid'))
                ->orWhereIn('record_uuid', Medication::query()->where(function (Builder $row) use ($user): void {
                    $row->whereHasMorph('subject', [Mother::class], fn (Builder $mother) => $mother->visibleTo($user))
                        ->orWhereHasMorph('subject', [Baby::class], fn (Builder $baby) => $baby->visibleTo($user));
                })->select('uuid'))
                ->orWhereIn('record_uuid', Complication::query()->where(function (Builder $row) use ($user): void {
                    $row->whereHasMorph('subject', [Mother::class], fn (Builder $mother) => $mother->visibleTo($user))
                        ->orWhereHasMorph('subject', [Baby::class], fn (Builder $baby) => $baby->visibleTo($user));
                })->select('uuid'));
        });
    }
}

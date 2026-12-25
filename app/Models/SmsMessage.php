<?php

namespace App\Models;

use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasUuid;
use Database\Factories\SmsMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmsMessage extends Model
{
    /** @use HasFactory<SmsMessageFactory> */
    use Auditable, HasFactory, HasUuid;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'recipient_type' => SmsRecipientType::class,
            'phone' => 'encrypted',
            'message_type' => SmsType::class,
            'body' => 'encrypted',
            'scheduled_for' => 'datetime',
            'status' => SmsStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cost' => 'decimal:4',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('mother', fn (Builder $mother) => $mother->visibleTo($user));
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MessageTemplate::class, 'message_template_id');
    }

    public function weeklyTip(): BelongsTo
    {
        return $this->belongsTo(WeeklyTip::class);
    }

    public function scheduleItem(): BelongsTo
    {
        return $this->belongsTo(ScheduleItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(SmsDeliveryReceipt::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

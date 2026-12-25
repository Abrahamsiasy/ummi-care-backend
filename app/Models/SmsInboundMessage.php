<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\SmsInboundMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsInboundMessage extends Model
{
    /** @use HasFactory<SmsInboundMessageFactory> */
    use Auditable, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'body' => 'encrypted',
            'is_stop' => 'boolean',
            'received_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $inner) use ($user): void {
            $inner->whereHas('mother', fn (Builder $mother) => $mother->visibleTo($user));
            if ($user->can('messages.view_log')) {
                $inner->orWhereNull('mother_id');
            }
        });
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}

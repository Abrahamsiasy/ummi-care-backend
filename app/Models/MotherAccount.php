<?php

namespace App\Models;

use App\Enums\MotherAccountStatus;
use Database\Factories\MotherAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class MotherAccount extends Authenticatable
{
    /** @use HasFactory<MotherAccountFactory> */
    use HasApiTokens, HasFactory;

    protected $guarded = [];

    protected $hidden = [
        'pin_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => MotherAccountStatus::class,
            'last_login_at' => 'datetime',
        ];
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function isActive(): bool
    {
        return $this->status === MotherAccountStatus::Active;
    }
}

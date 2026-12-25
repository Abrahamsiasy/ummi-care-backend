<?php

namespace App\Models;

use App\Enums\UnassignReason;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\MotherMidwifeAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MotherMidwifeAssignment extends Model
{
    /** @use HasFactory<MotherMidwifeAssignmentFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'assigned_at' => 'datetime',
            'unassigned_at' => 'datetime',
            'unassign_reason' => UnassignReason::class,
        ];
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Mother::class);
    }

    public function midwife(): BelongsTo
    {
        return $this->belongsTo(User::class, 'midwife_id');
    }
}

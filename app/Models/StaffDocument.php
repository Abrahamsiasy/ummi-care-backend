<?php

namespace App\Models;

use App\Enums\DocumentVerificationStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\StaffDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffDocument extends Model
{
    /** @use HasFactory<StaffDocumentFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'document_number' => 'encrypted',
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'verification_status' => DocumentVerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(StaffDocumentType::class, 'staff_document_type_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isCurrent(): bool
    {
        if ($this->verification_status !== DocumentVerificationStatus::Verified) {
            return false;
        }

        return $this->expiry_date === null || $this->expiry_date->gte(now()->startOfDay());
    }
}

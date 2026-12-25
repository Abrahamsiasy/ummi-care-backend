<?php

namespace App\Models;

use App\Enums\ComplianceStatus;
use App\Enums\EmploymentType;
use App\Enums\Sex;
use App\Models\Concerns\Auditable;
use App\Services\StaffDocumentService;
use Database\Factories\StaffProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffProfile extends Model
{
    /** @use HasFactory<StaffProfileFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'employment_type' => EmploymentType::class,
            'date_of_birth' => 'date',
            'date_joined' => 'date',
            'date_left' => 'date',
            'languages_spoken' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (StaffProfile $profile): void {
            $name = trim($profile->first_name.' '.$profile->last_name);
            if ($profile->user && $profile->user->name !== $name) {
                $profile->user->forceFill(['name' => $name])->save();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cadre(): BelongsTo
    {
        return $this->belongsTo(StaffCadre::class, 'cadre_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(PartnerOrganization::class, 'partner_organization_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StaffDocument::class);
    }

    public function displayName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function complianceStatus(): ComplianceStatus
    {
        return app(StaffDocumentService::class)->complianceFor($this);
    }
}

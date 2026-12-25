<?php

namespace App\Models;

use App\Enums\PartnerStatus;
use App\Enums\PartnerType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\TracksAuthor;
use Database\Factories\PartnerOrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerOrganization extends Model
{
    /** @use HasFactory<PartnerOrganizationFactory> */
    use Auditable, HasFactory, TracksAuthor;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'status' => PartnerStatus::class,
        ];
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'partner_organization_areas')
            ->withTimestamps();
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }
}

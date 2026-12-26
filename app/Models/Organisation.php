<?php

namespace App\Models;

use App\Enums\BillingPlan;
use App\Enums\OrganisationStatus;
use App\Enums\OrganisationType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\TracksAuthor;
use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use Auditable, HasFactory, TracksAuthor;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => OrganisationType::class,
            'status' => OrganisationStatus::class,
            'billing_plan' => BillingPlan::class,
            'contract_start' => 'date',
            'contract_end' => 'date',
        ];
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }
}

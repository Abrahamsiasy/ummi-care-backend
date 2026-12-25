<?php

namespace App\Services\Mothers;

use App\Enums\AuditAction;
use App\Enums\ConsentType;
use App\Enums\RoleName;
use App\Exceptions\DomainException;
use App\Models\Mother;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Settings;
use Illuminate\Support\Facades\DB;

class MotherAnonymiser
{
    public function __construct(private AuditLogger $audit) {}

    public function dueForReview()
    {
        $days = (int) Settings::get('privacy.withdrawn_review_days', 30);

        return Mother::query()
            ->where('status', 'inactive')
            ->where('first_name', '!=', 'Withdrawn')
            ->whereHas('consents', function ($q) use ($days): void {
                $q->where('consent_type', ConsentType::DataStorage)
                    ->where('granted', false)
                    ->where('withdrawn_at', '<=', now()->subDays($days));
            })
            ->get();
    }

    public function anonymise(Mother $mother, User $admin, User $clinicalLead): Mother
    {
        if (! $admin->hasRoleName(RoleName::Admin) && ! $admin->hasRoleName(RoleName::SuperAdmin)) {
            throw new DomainException(__('mothers.anonymise_needs_admin'), 403);
        }
        if (! $clinicalLead->hasRoleName(RoleName::ClinicalLead) && ! $clinicalLead->hasRoleName(RoleName::SuperAdmin)) {
            throw new DomainException(__('mothers.anonymise_needs_clinical_lead'), 403);
        }
        if ($admin->id === $clinicalLead->id && ! $admin->hasRoleName(RoleName::SuperAdmin)) {
            throw new DomainException(__('mothers.anonymise_two_users'), 403);
        }

        return DB::transaction(function () use ($mother, $admin, $clinicalLead) {
            $mother->update([
                'first_name' => 'Withdrawn',
                'middle_name' => null,
                'last_name' => 'Withdrawn',
                'phone' => null,
                'phone_hash' => null,
                'alternate_contact_name' => null,
                'alternate_contact_relationship' => null,
                'alternate_contact_phone' => null,
                'village' => null,
                'home_directions' => null,
                'home_latitude' => null,
                'home_longitude' => null,
                'photo_path' => null,
                'notes' => 'Withdrawn',
            ]);

            $this->audit->write(AuditAction::Updated, $mother, null, [
                'anonymised_by' => $admin->id,
                'approved_by' => $clinicalLead->id,
            ]);

            return $mother->fresh();
        });
    }
}

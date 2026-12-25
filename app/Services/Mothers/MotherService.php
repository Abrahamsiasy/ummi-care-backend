<?php

namespace App\Services\Mothers;

use App\Enums\AuditAction;
use App\Enums\MotherStatus;
use App\Enums\PregnancyStatus;
use App\Exceptions\DomainException;
use App\Models\Mother;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\BlindIndex;
use App\Support\Phone;

class MotherService
{
    public function __construct(
        private LaterModuleHooks $later,
        private PregnancyService $pregnancies,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Mother $mother, array $data, User $by): Mother
    {
        if ($mother->isReadOnly() && ! $mother->hasDataStorageConsent()) {
            throw new DomainException(__('mothers.record_read_only'));
        }

        $phone = array_key_exists('phone', $data) ? Phone::normalise($data['phone']) : $mother->phone;
        $phoneChanged = array_key_exists('phone', $data) && $phone !== $mother->phone;

        $mother->update([
            'first_name' => isset($data['first_name']) ? trim($data['first_name']) : $mother->first_name,
            'middle_name' => $data['middle_name'] ?? $mother->middle_name,
            'last_name' => isset($data['last_name']) ? trim($data['last_name']) : $mother->last_name,
            'phone' => $phone,
            'phone_hash' => BlindIndex::hash($phone),
            'phone_type' => $data['phone_type'] ?? $mother->phone_type,
            'phone_owner' => $data['phone_owner'] ?? $mother->phone_owner,
            'alternate_contact_name' => $data['alternate_contact_name'] ?? $mother->alternate_contact_name,
            'alternate_contact_relationship' => $data['alternate_contact_relationship'] ?? $mother->alternate_contact_relationship,
            'alternate_contact_phone' => array_key_exists('alternate_contact_phone', $data)
                ? Phone::normalise($data['alternate_contact_phone'])
                : $mother->alternate_contact_phone,
            'preferred_language_code' => $data['preferred_language_code'] ?? $mother->preferred_language_code,
            'can_read_sms' => $data['can_read_sms'] ?? $mother->can_read_sms,
            'area_id' => $data['area_id'] ?? $mother->area_id,
            'village' => $data['village'] ?? $mother->village,
            'home_directions' => $data['home_directions'] ?? $mother->home_directions,
            'marital_status' => $data['marital_status'] ?? $mother->marital_status,
            'education_level' => $data['education_level'] ?? $mother->education_level,
            'household_size' => $data['household_size'] ?? $mother->household_size,
            'blood_group' => $data['blood_group'] ?? $mother->blood_group,
            'no_known_allergies' => $data['no_known_allergies'] ?? $mother->no_known_allergies,
            'notes' => $data['notes'] ?? $mother->notes,
            'phone_may_be_wrong' => $phoneChanged ? false : $mother->phone_may_be_wrong,
        ]);

        return $mother->fresh();
    }

    public function changeStatus(Mother $mother, MotherStatus $status, User $by, ?string $deceasedDate = null): Mother
    {
        if ($status === MotherStatus::Deceased && ! $deceasedDate) {
            throw new DomainException(__('mothers.deceased_date_required'));
        }

        $mother->update([
            'status' => $status,
            'status_changed_at' => now(),
            'deceased_date' => $status === MotherStatus::Deceased ? $deceasedDate : $mother->deceased_date,
        ]);

        if (in_array($status, [MotherStatus::Deceased, MotherStatus::LostToFollowUp, MotherStatus::TransferredOut], true)) {
            $this->later->cancelOpenScheduleItems($mother, $status->value);
            $this->later->cancelQueuedSms($mother);
        }

        if ($status === MotherStatus::Deceased && $mother->activePregnancy) {
            $this->pregnancies->changeStatus(
                $mother->activePregnancy,
                PregnancyStatus::EndedEarly,
                'other',
                $deceasedDate ?? now()->toDateString(),
            );
        }

        return $mother->fresh();
    }

    public function delete(Mother $mother, string $reason): void
    {
        if (blank($reason)) {
            throw new DomainException(__('mothers.delete_reason_required'));
        }

        $mother->delete();
    }

    public function restore(Mother $mother): Mother
    {
        $mother->restore();

        return $mother->fresh();
    }

    public function recordView(Mother $mother): void
    {
        $this->audit->write(AuditAction::Viewed, $mother);
    }

    public function searchByPhone(string $phone): ?Mother
    {
        $normalised = Phone::normalise($phone);
        $hash = BlindIndex::hash($normalised);

        return $hash ? Mother::query()->where('phone_hash', $hash)->first() : null;
    }
}

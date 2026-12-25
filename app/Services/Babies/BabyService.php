<?php

namespace App\Services\Babies;

use App\Enums\AuditAction;
use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\RoleName;
use App\Events\BabyDied;
use App\Events\BabyTransferred;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\User;
use App\Notifications\BabyDiedNotification;
use App\Services\Access\ScopeResolver;
use App\Services\AuditLogger;
use App\Services\Settings;
use App\Support\BlindIndex;
use App\Support\Phone;
use Illuminate\Support\Carbon;

class BabyService
{
    public function __construct(
        private ScopeResolver $scope,
        private AuditLogger $audit,
    ) {}

    public function recordView(Baby $baby): void
    {
        $this->audit->write(AuditAction::Viewed, $baby);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Baby $baby, array $data): Baby
    {
        $this->assertWritable($baby);
        $phone = $baby->caregiver_phone;
        $hash = $baby->caregiver_phone_hash;
        if (array_key_exists('caregiver_phone', $data)) {
            $phone = $data['caregiver_phone'] ? Phone::normalise($data['caregiver_phone']) : null;
            if ($data['caregiver_phone'] && $phone === null) {
                throw new DomainException(__('babies.caregiver_phone_invalid'));
            }
            $hash = BlindIndex::hash($phone);
        }

        $baby->update([
            'first_name' => array_key_exists('first_name', $data) ? $data['first_name'] : $baby->first_name,
            'last_name' => array_key_exists('last_name', $data) ? $data['last_name'] : $baby->last_name,
            'sex' => $data['sex'] ?? $baby->sex,
            'caregiver_name' => array_key_exists('caregiver_name', $data) ? $data['caregiver_name'] : $baby->caregiver_name,
            'caregiver_relationship' => array_key_exists('caregiver_relationship', $data) ? $data['caregiver_relationship'] : $baby->caregiver_relationship,
            'caregiver_phone' => $phone,
            'caregiver_phone_hash' => $hash,
            'birth_registration_done' => array_key_exists('birth_registration_done', $data) ? (bool) $data['birth_registration_done'] : $baby->birth_registration_done,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $baby->notes,
        ]);

        return $baby->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBirthDetails(Baby $baby, array $data, User $by): Baby
    {
        $this->assertWritable($baby);
        if ($baby->birth_outcome === BirthOutcome::Stillbirth) {
            foreach (['apgar_1min', 'apgar_5min', 'current_feeding_type', 'caregiver_name'] as $field) {
                if (! empty($data[$field])) {
                    throw new DomainException(__('babies.stillbirth_field_rejected', ['field' => $field]));
                }
            }
        }

        $weight = array_key_exists('birth_weight_g', $data) ? ($data['birth_weight_g'] !== null && $data['birth_weight_g'] !== '' ? (int) $data['birth_weight_g'] : null) : $baby->birth_weight_g;
        if ($weight !== null && ($weight < 300 || $weight > 6500)) {
            throw new DomainException(__('babies.birth_weight_range'));
        }
        $gestation = array_key_exists('gestation_weeks_at_birth', $data) ? (int) $data['gestation_weeks_at_birth'] : $baby->gestation_weeks_at_birth;
        if ($gestation < 20 || $gestation > 45) {
            throw new DomainException(__('babies.gestation_range'));
        }

        $pretermWeeks = (int) Settings::get('clinical.preterm_weeks', 37);
        $lowWeight = (int) Settings::get('clinical.low_birth_weight_g', 2500);

        $baby->update([
            'gestation_weeks_at_birth' => $gestation,
            'is_preterm' => $gestation < $pretermWeeks,
            'birth_weight_g' => $weight,
            'is_low_birth_weight' => $weight === null ? null : $weight < $lowWeight,
            'birth_length_cm' => array_key_exists('birth_length_cm', $data) ? $data['birth_length_cm'] : $baby->birth_length_cm,
            'head_circumference_cm' => array_key_exists('head_circumference_cm', $data) ? $data['head_circumference_cm'] : $baby->head_circumference_cm,
            'apgar_1min' => array_key_exists('apgar_1min', $data) ? $data['apgar_1min'] : $baby->apgar_1min,
            'apgar_5min' => array_key_exists('apgar_5min', $data) ? $data['apgar_5min'] : $baby->apgar_5min,
            'cried_at_birth' => array_key_exists('cried_at_birth', $data) ? $data['cried_at_birth'] : $baby->cried_at_birth,
            'needed_resuscitation' => array_key_exists('needed_resuscitation', $data) ? $data['needed_resuscitation'] : $baby->needed_resuscitation,
            'breastfed_within_1_hour' => array_key_exists('breastfed_within_1_hour', $data) ? $data['breastfed_within_1_hour'] : $baby->breastfed_within_1_hour,
            'current_feeding_type' => array_key_exists('current_feeding_type', $data) ? $data['current_feeding_type'] : $baby->current_feeding_type,
            'birth_defects_present' => array_key_exists('birth_defects_present', $data) ? (bool) $data['birth_defects_present'] : $baby->birth_defects_present,
        ]);

        return $baby->fresh();
    }

    public function isEditLocked(Baby $baby): bool
    {
        $hours = (int) Settings::get('visits.edit_lock_hours', 48);

        return $baby->created_at->lte(now()->subHours($hours));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function changeStatus(Baby $baby, BabyStatus $to, array $data, User $by): Baby
    {
        $this->assertWritable($baby);
        $from = $baby->status;

        if (in_array($from, [BabyStatus::Died, BabyStatus::NotApplicable], true)) {
            throw new DomainException(__('babies.status_change_denied'));
        }

        if ($from === BabyStatus::Alive && $to === BabyStatus::Died) {
            if (empty($data['death_date'])) {
                throw new DomainException(__('babies.death_date_required'));
            }
            $death = Carbon::parse($data['death_date'])->startOfDay();
            if ($death->lt($baby->birth_date) || $death->isFuture()) {
                throw new DomainException(__('babies.death_date_invalid'));
            }
            $baby->update([
                'status' => BabyStatus::Died,
                'death_date' => $death->toDateString(),
                'death_cause' => $data['death_cause'] ?? null,
            ]);
            if ($baby->birth_date->diffInDays($death) <= 28) {
                $history = $baby->mother->obstetricHistory;
                if ($history) {
                    $history->update(['neonatal_deaths_count' => $history->neonatal_deaths_count + 1]);
                }
            }
            event(new BabyDied($baby->id));
            $this->notifySupervisors($baby, new BabyDiedNotification($baby->fresh()));

            return $baby->fresh();
        }

        if ($from === BabyStatus::Alive && $to === BabyStatus::TransferredOut) {
            if (blank($data['reason'] ?? null)) {
                throw new DomainException(__('babies.reason_required'));
            }
            $baby->update(['status' => BabyStatus::TransferredOut, 'notes' => $data['reason']]);
            event(new BabyTransferred($baby->id));

            return $baby->fresh();
        }

        if ($from === BabyStatus::Alive && $to === BabyStatus::LostToFollowUp) {
            if (! $by->hasRoleName(RoleName::Supervisor) && ! $by->hasRoleName(RoleName::SuperAdmin)) {
                throw new DomainException(__('babies.lost_supervisor_only'), 403);
            }
            $baby->update(['status' => BabyStatus::LostToFollowUp]);

            return $baby->fresh();
        }

        if (in_array($from, [BabyStatus::LostToFollowUp, BabyStatus::TransferredOut], true) && $to === BabyStatus::Alive) {
            if (! $by->hasRoleName(RoleName::Supervisor) && ! $by->hasRoleName(RoleName::Midwife) && ! $by->hasRoleName(RoleName::SuperAdmin)) {
                throw new DomainException(__('babies.return_alive_denied'), 403);
            }
            $baby->update(['status' => BabyStatus::Alive]);

            return $baby->fresh();
        }

        throw new DomainException(__('babies.status_change_denied'));
    }

    private function assertWritable(Baby $baby): void
    {
        if (! $baby->mother->hasDataStorageConsent()) {
            throw new DomainException(__('mothers.no_health_consent'));
        }
    }

    private function notifySupervisors(Baby $baby, object $notification): void
    {
        User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => in_array($baby->mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
            ->each(fn (User $supervisor) => $supervisor->notify($notification));
    }
}

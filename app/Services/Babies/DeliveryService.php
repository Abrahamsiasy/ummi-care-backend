<?php

namespace App\Services\Babies;

use App\Enums\AttendantType;
use App\Enums\AuditAction;
use App\Enums\BabySex;
use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\ConditionCategory;
use App\Enums\DeliveryMode;
use App\Enums\DeliveryPlaceType;
use App\Enums\FeedingType;
use App\Enums\MotherDeliveryOutcome;
use App\Enums\MotherStatus;
use App\Enums\PregnancyStatus;
use App\Enums\RoleName;
use App\Events\BabyRegistered;
use App\Events\BirthDateChanged;
use App\Events\DeliveryRecorded;
use App\Events\MotherDied;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\Delivery;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\ObstetricHistory;
use App\Models\Pregnancy;
use App\Models\User;
use App\Notifications\MotherDiedNotification;
use App\Services\Access\ScopeResolver;
use App\Services\AuditLogger;
use App\Services\Mothers\HealthRecordService;
use App\Services\Settings;
use App\Support\BlindIndex;
use App\Support\Phone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeliveryService
{
    public function __construct(
        private HealthRecordService $health,
        private ScopeResolver $scope,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function record(array $payload, User $by): Delivery
    {
        return DB::transaction(function () use ($payload, $by): Delivery {
            $pregnancy = Pregnancy::query()->with('mother')->findOrFail($payload['pregnancy_id']);
            $mother = $pregnancy->mother;
            $this->assertMotherWritable($mother);
            $this->assertPregnancyCanDeliver($pregnancy);

            $babies = array_values($payload['babies'] ?? []);
            $this->assertDelivery($payload, $pregnancy, $babies, $by);

            $warnings = $this->warnings($payload, $pregnancy, $babies);
            $deliveryDate = Carbon::parse($payload['delivery_date'])->startOfDay();
            $lateAfter = (int) Settings::get('deliveries.recorded_late_after_days', 7);

            $delivery = Delivery::query()->create([
                'uuid' => $payload['uuid'] ?? null,
                'pregnancy_id' => $pregnancy->id,
                'mother_id' => $mother->id,
                'delivery_date' => $deliveryDate->toDateString(),
                'delivery_time' => $payload['delivery_time'] ?? null,
                'place_type' => $payload['place_type'],
                'facility_id' => $payload['facility_id'] ?? null,
                'place_other_text' => $payload['place_other_text'] ?? null,
                'attendant_type' => $payload['attendant_type'],
                'attended_by_user_id' => $payload['attended_by_user_id'] ?? null,
                'attendant_name' => $payload['attendant_name'] ?? null,
                'delivery_mode' => $payload['delivery_mode'],
                'labour_duration_hours' => $payload['labour_duration_hours'] ?? null,
                'estimated_blood_loss_ml' => $payload['estimated_blood_loss_ml'] ?? null,
                'placenta_complete' => $payload['placenta_complete'] ?? null,
                'babies_born_count' => (int) $payload['babies_born_count'],
                'mother_outcome' => $payload['mother_outcome'],
                'mother_death_date' => $payload['mother_death_date'] ?? null,
                'source' => $payload['source'],
                'recorded_late' => $deliveryDate->diffInDays(now()->startOfDay()) > $lateAfter,
                'recorded_by' => $by->id,
                'notes' => $payload['notes'] ?? null,
            ]);

            $createdBabies = [];
            foreach ($babies as $index => $babyPayload) {
                $createdBabies[] = $this->createBaby($delivery, $mother, $pregnancy, $babyPayload, $index + 1, (bool) ($payload['offline'] ?? false));
            }

            foreach ($payload['complications'] ?? [] as $complication) {
                $complication['pregnancy_id'] = $pregnancy->id;
                $complication['detected_date'] = $complication['detected_date'] ?? $deliveryDate->toDateString();
                $this->health->addComplication($mother, $complication);
            }

            foreach ($payload['medications'] ?? [] as $medication) {
                $medication['start_date'] = $medication['start_date'] ?? $deliveryDate->toDateString();
                $this->health->addMedication($mother, $medication);
            }

            $pregnancy->update([
                'status' => PregnancyStatus::Delivered,
                'outcome_date' => $deliveryDate->toDateString(),
            ]);

            $this->applyHistory($mother, $delivery, $createdBabies, $payload['complications'] ?? []);

            if (($payload['mother_outcome'] ?? null) === MotherDeliveryOutcome::Died->value
                || ($payload['mother_outcome'] ?? null) === MotherDeliveryOutcome::Died) {
                $mother->update([
                    'status' => MotherStatus::Deceased,
                    'deceased_date' => $payload['mother_death_date'],
                    'status_changed_at' => now(),
                ]);
                event(new MotherDied($mother->id));
                $this->notifySupervisors($mother, new MotherDiedNotification($mother->fresh()));
            }

            event(new DeliveryRecorded($delivery->id));
            foreach ($createdBabies as $baby) {
                if ($baby->isLiveBirth()) {
                    event(new BabyRegistered($baby->id));
                }
            }

            $delivery = $delivery->fresh(['babies', 'pregnancy', 'mother']);
            $delivery->warnings = $warnings;

            return $delivery;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Delivery $delivery, array $payload, User $by): Delivery
    {
        return DB::transaction(function () use ($delivery, $payload): Delivery {
            $this->assertMotherWritable($delivery->mother);
            $oldDate = $delivery->delivery_date->toDateString();
            $newDate = isset($payload['delivery_date'])
                ? Carbon::parse($payload['delivery_date'])->toDateString()
                : $oldDate;

            $delivery->update([
                'delivery_date' => $newDate,
                'delivery_time' => array_key_exists('delivery_time', $payload) ? $payload['delivery_time'] : $delivery->delivery_time,
                'place_type' => $payload['place_type'] ?? $delivery->place_type,
                'facility_id' => array_key_exists('facility_id', $payload) ? $payload['facility_id'] : $delivery->facility_id,
                'place_other_text' => array_key_exists('place_other_text', $payload) ? $payload['place_other_text'] : $delivery->place_other_text,
                'attendant_type' => $payload['attendant_type'] ?? $delivery->attendant_type,
                'attended_by_user_id' => array_key_exists('attended_by_user_id', $payload) ? $payload['attended_by_user_id'] : $delivery->attended_by_user_id,
                'attendant_name' => array_key_exists('attendant_name', $payload) ? $payload['attendant_name'] : $delivery->attendant_name,
                'delivery_mode' => $payload['delivery_mode'] ?? $delivery->delivery_mode,
                'labour_duration_hours' => array_key_exists('labour_duration_hours', $payload) ? $payload['labour_duration_hours'] : $delivery->labour_duration_hours,
                'estimated_blood_loss_ml' => array_key_exists('estimated_blood_loss_ml', $payload) ? $payload['estimated_blood_loss_ml'] : $delivery->estimated_blood_loss_ml,
                'placenta_complete' => array_key_exists('placenta_complete', $payload) ? $payload['placenta_complete'] : $delivery->placenta_complete,
                'mother_outcome' => $payload['mother_outcome'] ?? $delivery->mother_outcome,
                'mother_death_date' => array_key_exists('mother_death_date', $payload) ? $payload['mother_death_date'] : $delivery->mother_death_date,
                'source' => $payload['source'] ?? $delivery->source,
                'notes' => array_key_exists('notes', $payload) ? $payload['notes'] : $delivery->notes,
            ]);

            if ($newDate !== $oldDate) {
                $this->syncBirthDate($delivery->fresh(['babies.growthMeasurements', 'pregnancy']), $newDate);
                event(new BirthDateChanged($delivery->id));
            }

            return $delivery->fresh(['babies']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function addBaby(Delivery $delivery, array $payload, User $by, string $reason): Baby
    {
        if (blank($reason)) {
            throw new DomainException(__('babies.reason_required'));
        }

        return DB::transaction(function () use ($delivery, $payload, $reason): Baby {
            $this->assertMotherWritable($delivery->mother);
            $order = (int) $delivery->babies()->max('birth_order') + 1;
            $baby = $this->createBaby($delivery, $delivery->mother, $delivery->pregnancy, $payload, $order, false);
            $delivery->update(['babies_born_count' => $delivery->babies()->count()]);
            $this->audit->write(
                AuditAction::Updated,
                $delivery,
                null,
                ['reason' => $reason, 'added_baby_id' => $baby->id],
            );
            if ($baby->isLiveBirth()) {
                event(new BabyRegistered($baby->id));
            }

            return $baby;
        });
    }

    public function removeBaby(Baby $baby, User $by, string $reason): void
    {
        if (blank($reason)) {
            throw new DomainException(__('babies.reason_required'));
        }

        DB::transaction(function () use ($baby, $reason): void {
            $delivery = $baby->delivery;
            $this->assertMotherWritable($baby->mother);
            $baby->delete();
            $delivery->update(['babies_born_count' => $delivery->babies()->count()]);
            $this->audit->write(
                AuditAction::Updated,
                $delivery,
                null,
                ['reason' => $reason, 'removed_baby_id' => $baby->id],
            );
        });
    }

    public function delete(Delivery $delivery, User $by): void
    {
        if ($this->hasPostnatalOrBabyVisits($delivery)) {
            throw new DomainException(__('babies.delivery_has_visits'));
        }

        DB::transaction(function () use ($delivery): void {
            $mother = $delivery->mother;
            $pregnancy = $delivery->pregnancy;
            $babies = $delivery->babies()->get();
            $this->reverseHistory($mother, $delivery, $babies);
            foreach ($babies as $baby) {
                $baby->delete();
            }
            $delivery->delete();
            $pregnancy->update([
                'status' => PregnancyStatus::Active,
                'outcome_date' => null,
            ]);
        });
    }

    public function assignNumbersOnSync(Mother $mother): void
    {
        if (! $mother->mother_number) {
            return;
        }

        foreach ($mother->babies()->whereNull('baby_number')->orderBy('id')->get() as $baby) {
            $baby->update(['baby_number' => $mother->mother_number.'-'.$baby->birth_order]);
        }
    }

    public function hasPostnatalOrBabyVisits(Delivery $delivery): bool
    {
        if (! Schema::hasTable('visits')) {
            return false;
        }

        $babyIds = $delivery->babies()->pluck('id');

        return DB::table('visits')
            ->where(function ($query) use ($delivery, $babyIds): void {
                $query->where('mother_id', $delivery->mother_id)
                    ->whereIn('visit_type', ['postnatal', 'pnc', 'baby_checkup']);
                if ($babyIds->isNotEmpty() && Schema::hasColumn('visits', 'baby_id')) {
                    $query->orWhereIn('baby_id', $babyIds);
                }
            })
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array<string, mixed>>  $babies
     */
    private function assertDelivery(array $payload, Pregnancy $pregnancy, array $babies, User $by): void
    {
        $count = (int) ($payload['babies_born_count'] ?? 0);
        if ($count < 1 || $count > 5) {
            throw new DomainException(__('babies.babies_born_count_range'));
        }
        if ($count !== count($babies)) {
            throw new DomainException(__('babies.babies_count_mismatch'));
        }

        $deliveryDate = Carbon::parse($payload['delivery_date'] ?? '')->startOfDay();
        if ($deliveryDate->isFuture()) {
            throw new DomainException(__('mothers.date_in_future'));
        }
        if ($pregnancy->lmp_date && $deliveryDate->lt($pregnancy->lmp_date->copy()->addWeeks(20))) {
            throw new DomainException(__('babies.delivery_before_20_weeks'));
        }

        $place = $payload['place_type'] ?? null;
        if ($place === DeliveryPlaceType::Facility->value || $place === DeliveryPlaceType::Facility) {
            if (empty($payload['facility_id']) || ! Facility::query()->whereKey($payload['facility_id'])->exists()) {
                throw new DomainException(__('babies.facility_required'));
            }
        }
        if (($place === DeliveryPlaceType::Other->value || $place === DeliveryPlaceType::Other) && blank($payload['place_other_text'] ?? null)) {
            throw new DomainException(__('babies.place_other_required'));
        }

        $attendant = $payload['attendant_type'] ?? null;
        if ($attendant === AttendantType::ProjectMidwife->value || $attendant === AttendantType::ProjectMidwife) {
            $midwife = ! empty($payload['attended_by_user_id']) ? User::query()->find($payload['attended_by_user_id']) : null;
            if (! $midwife || ! $midwife->hasRoleName(RoleName::Midwife)) {
                throw new DomainException(__('babies.midwife_required'));
            }
        }

        if (($payload['mother_outcome'] ?? null) === MotherDeliveryOutcome::Died->value
            || ($payload['mother_outcome'] ?? null) === MotherDeliveryOutcome::Died) {
            if (empty($payload['mother_death_date'])) {
                throw new DomainException(__('babies.mother_death_date_required'));
            }
        }

        foreach ($babies as $baby) {
            $this->assertBabyPayload($baby, $payload);
        }
    }

    /**
     * @param  array<string, mixed>  $baby
     * @param  array<string, mixed>  $delivery
     */
    private function assertBabyPayload(array $baby, array $delivery): void
    {
        $outcome = $baby['birth_outcome'] ?? BirthOutcome::LiveBirth->value;
        $stillbirth = $outcome === BirthOutcome::Stillbirth->value || $outcome === BirthOutcome::Stillbirth;

        if ($stillbirth) {
            foreach (['apgar_1min', 'apgar_5min', 'cried_at_birth', 'needed_resuscitation', 'breastfed_within_1_hour', 'current_feeding_type', 'caregiver_name', 'caregiver_relationship', 'caregiver_phone', 'head_circumference_cm', 'birth_length_cm'] as $field) {
                if (array_key_exists($field, $baby) && $baby[$field] !== null && $baby[$field] !== '') {
                    throw new DomainException(__('babies.stillbirth_field_rejected', ['field' => $field]));
                }
            }
        } else {
            $motherDied = ($delivery['mother_outcome'] ?? null) === MotherDeliveryOutcome::Died->value
                || ($delivery['mother_outcome'] ?? null) === MotherDeliveryOutcome::Died;
            if ($motherDied && (blank($baby['caregiver_name'] ?? null) || blank($baby['caregiver_relationship'] ?? null))) {
                throw new DomainException(__('babies.caregiver_required'));
            }
        }

        if (! empty($baby['birth_weight_g']) && ((int) $baby['birth_weight_g'] < 300 || (int) $baby['birth_weight_g'] > 6500)) {
            throw new DomainException(__('babies.birth_weight_range'));
        }
        if (! empty($baby['birth_length_cm']) && ((float) $baby['birth_length_cm'] < 25 || (float) $baby['birth_length_cm'] > 65)) {
            throw new DomainException(__('babies.birth_length_range'));
        }
        if (! empty($baby['head_circumference_cm']) && ((float) $baby['head_circumference_cm'] < 20 || (float) $baby['head_circumference_cm'] > 45)) {
            throw new DomainException(__('babies.head_range'));
        }
        foreach (['apgar_1min', 'apgar_5min'] as $apgar) {
            if (isset($baby[$apgar]) && $baby[$apgar] !== '' && ((int) $baby[$apgar] < 0 || (int) $baby[$apgar] > 10)) {
                throw new DomainException(__('babies.apgar_range'));
            }
        }

        if (! empty($baby['birth_defects_present'])) {
            $typeId = $baby['congenital_condition_type_id'] ?? null;
            $type = $typeId ? ConditionType::query()->find($typeId) : null;
            if (! $type || $type->category !== ConditionCategory::Congenital) {
                throw new DomainException(__('babies.congenital_required'));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array<string, mixed>>  $babies
     * @return list<string>
     */
    private function warnings(array $payload, Pregnancy $pregnancy, array $babies): array
    {
        $warnings = [];
        $weeks = $this->gestationWeeks($pregnancy, Carbon::parse($payload['delivery_date']));
        if ($weeks < 28) {
            $warnings[] = __('babies.very_early');
        }
        if ((int) $pregnancy->fetuses_count !== (int) $payload['babies_born_count']) {
            $warnings[] = __('babies.expected_babies', [
                'expected' => $pregnancy->fetuses_count,
                'recorded' => $payload['babies_born_count'],
            ]);
        }

        return $warnings;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createBaby(Delivery $delivery, Mother $mother, Pregnancy $pregnancy, array $payload, int $order, bool $offline): Baby
    {
        $outcome = BirthOutcome::from($payload['birth_outcome'] ?? BirthOutcome::LiveBirth->value);
        $stillbirth = $outcome === BirthOutcome::Stillbirth;
        $gestation = isset($payload['gestation_weeks_at_birth']) && $payload['gestation_weeks_at_birth'] !== ''
            ? (int) $payload['gestation_weeks_at_birth']
            : $this->gestationWeeks($pregnancy, $delivery->delivery_date);
        if ($gestation < 20 || $gestation > 45) {
            throw new DomainException(__('babies.gestation_range'));
        }

        $weight = isset($payload['birth_weight_g']) && $payload['birth_weight_g'] !== '' ? (int) $payload['birth_weight_g'] : null;
        $pretermWeeks = (int) Settings::get('clinical.preterm_weeks', 37);
        $lowWeight = (int) Settings::get('clinical.low_birth_weight_g', 2500);

        $phone = null;
        $phoneHash = null;
        if (! $stillbirth && ! empty($payload['caregiver_phone'])) {
            $phone = Phone::normalise($payload['caregiver_phone']);
            if ($phone === null) {
                throw new DomainException(__('babies.caregiver_phone_invalid'));
            }
            $phoneHash = BlindIndex::hash($phone);
        }

        $baby = Baby::query()->create([
            'uuid' => $payload['uuid'] ?? null,
            'baby_number' => ($offline || ! $mother->mother_number) ? null : $mother->mother_number.'-'.$order,
            'mother_id' => $mother->id,
            'delivery_id' => $delivery->id,
            'birth_order' => $order,
            'birth_outcome' => $outcome,
            'first_name' => $stillbirth ? null : ($payload['first_name'] ?? null),
            'last_name' => $stillbirth ? null : ($payload['last_name'] ?? null),
            'sex' => $payload['sex'] ?? BabySex::Undetermined,
            'birth_date' => $delivery->delivery_date,
            'birth_time' => $delivery->delivery_time,
            'gestation_weeks_at_birth' => $gestation,
            'is_preterm' => $gestation < $pretermWeeks,
            'birth_weight_g' => $weight,
            'is_low_birth_weight' => $weight === null ? null : $weight < $lowWeight,
            'birth_length_cm' => $stillbirth ? null : ($payload['birth_length_cm'] ?? null),
            'head_circumference_cm' => $stillbirth ? null : ($payload['head_circumference_cm'] ?? null),
            'apgar_1min' => $stillbirth ? null : ($payload['apgar_1min'] ?? null),
            'apgar_5min' => $stillbirth ? null : ($payload['apgar_5min'] ?? null),
            'cried_at_birth' => $stillbirth ? null : ($payload['cried_at_birth'] ?? null),
            'needed_resuscitation' => $stillbirth ? null : ($payload['needed_resuscitation'] ?? null),
            'breastfed_within_1_hour' => $stillbirth ? null : ($payload['breastfed_within_1_hour'] ?? null),
            'birth_defects_present' => (bool) ($payload['birth_defects_present'] ?? false),
            'current_feeding_type' => $stillbirth ? null : ($payload['current_feeding_type'] ?? FeedingType::Unknown),
            'no_known_allergies' => false,
            'status' => $stillbirth ? BabyStatus::NotApplicable : BabyStatus::Alive,
            'caregiver_name' => $stillbirth ? null : ($payload['caregiver_name'] ?? null),
            'caregiver_relationship' => $stillbirth ? null : ($payload['caregiver_relationship'] ?? null),
            'caregiver_phone' => $phone,
            'caregiver_phone_hash' => $phoneHash,
            'notes' => $payload['notes'] ?? null,
        ]);

        if (! empty($payload['birth_defects_present'])) {
            $this->health->addCondition($baby, [
                'condition_type_id' => $payload['congenital_condition_type_id'],
                'diagnosed_date' => $delivery->delivery_date->toDateString(),
                'source' => 'self_reported',
            ]);
        }

        return $baby;
    }

    public function gestationWeeks(Pregnancy $pregnancy, Carbon $birthDate): int
    {
        $eddDays = (int) Settings::get('pregnancy.edd_days_from_lmp', 280);
        $start = $pregnancy->edd_date->copy()->subDays($eddDays)->startOfDay();
        $days = (int) $start->diffInDays($birthDate->copy()->startOfDay(), false);

        return (int) floor(max(0, $days) / 7);
    }

    /**
     * @param  list<Baby>  $babies
     * @param  list<array<string, mixed>>  $complications
     */
    private function applyHistory(Mother $mother, Delivery $delivery, array $babies, array $complications): void
    {
        $history = $this->historyFor($mother);
        $gestation = $babies[0]->gestation_weeks_at_birth ?? 0;
        $minWeeks = (int) Settings::get('clinical.birth_count_min_weeks', 28);
        $stillbirths = collect($babies)->filter(fn (Baby $baby) => $baby->birth_outcome === BirthOutcome::Stillbirth)->count();
        $lowWeight = collect($babies)->filter(fn (Baby $baby) => $baby->is_low_birth_weight === true)->count();
        $preterm = collect($babies)->contains(fn (Baby $baby) => $baby->is_preterm);
        $heavy = $this->hasHeavyBleeding($complications);

        $history->update([
            'previous_pregnancies_count' => $history->previous_pregnancies_count + 1,
            'previous_births_count' => $history->previous_births_count + ($gestation >= $minWeeks ? 1 : 0),
            'stillbirths_count' => $history->stillbirths_count + $stillbirths,
            'caesarean_count' => $history->caesarean_count + ($delivery->delivery_mode === DeliveryMode::Caesarean ? 1 : 0),
            'assisted_deliveries_count' => $history->assisted_deliveries_count + ($delivery->delivery_mode === DeliveryMode::AssistedVaginal ? 1 : 0),
            'preterm_births_count' => $history->preterm_births_count + ($preterm ? 1 : 0),
            'low_birth_weight_count' => $history->low_birth_weight_count + $lowWeight,
            'had_heavy_bleeding_after_birth' => $history->had_heavy_bleeding_after_birth || $heavy,
            'last_delivery_date' => $delivery->delivery_date,
        ]);
        $mother->update(['history_recorded_at' => $mother->history_recorded_at ?? now()]);
    }

    /**
     * @param  Collection<int, Baby>  $babies
     */
    private function reverseHistory(Mother $mother, Delivery $delivery, $babies): void
    {
        $history = $mother->obstetricHistory;
        if (! $history) {
            return;
        }

        $gestation = $babies->first()?->gestation_weeks_at_birth ?? 0;
        $minWeeks = (int) Settings::get('clinical.birth_count_min_weeks', 28);
        $stillbirths = $babies->filter(fn (Baby $baby) => $baby->birth_outcome === BirthOutcome::Stillbirth)->count();
        $lowWeight = $babies->filter(fn (Baby $baby) => $baby->is_low_birth_weight === true)->count();
        $preterm = $babies->contains(fn (Baby $baby) => $baby->is_preterm);
        $neonatal = $babies->filter(function (Baby $baby) {
            return $baby->status === BabyStatus::Died
                && $baby->death_date
                && $baby->birth_date->diffInDays($baby->death_date) <= 28;
        })->count();

        $history->update([
            'previous_pregnancies_count' => max(0, $history->previous_pregnancies_count - 1),
            'previous_births_count' => max(0, $history->previous_births_count - ($gestation >= $minWeeks ? 1 : 0)),
            'stillbirths_count' => max(0, $history->stillbirths_count - $stillbirths),
            'caesarean_count' => max(0, $history->caesarean_count - ($delivery->delivery_mode === DeliveryMode::Caesarean ? 1 : 0)),
            'assisted_deliveries_count' => max(0, $history->assisted_deliveries_count - ($delivery->delivery_mode === DeliveryMode::AssistedVaginal ? 1 : 0)),
            'preterm_births_count' => max(0, $history->preterm_births_count - ($preterm ? 1 : 0)),
            'low_birth_weight_count' => max(0, $history->low_birth_weight_count - $lowWeight),
            'neonatal_deaths_count' => max(0, $history->neonatal_deaths_count - $neonatal),
        ]);
    }

    private function historyFor(Mother $mother): ObstetricHistory
    {
        return $mother->obstetricHistory ?? ObstetricHistory::query()->create([
            'mother_id' => $mother->id,
            'previous_pregnancies_count' => 0,
            'previous_births_count' => 0,
            'living_children_count' => 0,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $complications
     */
    private function hasHeavyBleeding(array $complications): bool
    {
        foreach ($complications as $row) {
            $type = ComplicationType::query()->find($row['complication_type_id'] ?? null);
            if ($type?->code === 'heavy_bleeding_after_birth') {
                return true;
            }
        }

        return false;
    }

    private function syncBirthDate(Delivery $delivery, string $newDate): void
    {
        $pregnancy = $delivery->pregnancy;
        foreach ($delivery->babies as $baby) {
            $gestation = $this->gestationWeeks($pregnancy, Carbon::parse($newDate));
            $pretermWeeks = (int) Settings::get('clinical.preterm_weeks', 37);
            $baby->update([
                'birth_date' => $newDate,
                'birth_time' => $delivery->delivery_time,
                'gestation_weeks_at_birth' => $gestation,
                'is_preterm' => $gestation < $pretermWeeks,
            ]);
            foreach ($baby->growthMeasurements as $measurement) {
                $measurement->update([
                    'age_days' => Carbon::parse($newDate)->diffInDays($measurement->measured_on),
                ]);
            }
        }
        $delivery->pregnancy->update(['outcome_date' => $newDate]);
    }

    private function assertPregnancyCanDeliver(Pregnancy $pregnancy): void
    {
        if ($pregnancy->delivery()->exists()) {
            throw new DomainException(__('babies.delivery_already_recorded'));
        }

        $alreadyDelivered = $pregnancy->status === PregnancyStatus::Delivered;
        if ($pregnancy->status !== PregnancyStatus::Active && ! $alreadyDelivered) {
            throw new DomainException(__('babies.pregnancy_not_active'));
        }
    }

    private function assertMotherWritable(Mother $mother): void
    {
        if (! $mother->hasDataStorageConsent()) {
            throw new DomainException(__('mothers.no_health_consent'));
        }
    }

    private function notifySupervisors(Mother $mother, object $notification): void
    {
        User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
            ->each(fn (User $supervisor) => $supervisor->notify($notification));
    }
}

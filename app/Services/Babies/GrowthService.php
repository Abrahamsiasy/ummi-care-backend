<?php

namespace App\Services\Babies;

use App\Enums\BabySex;
use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\GrowthIndicator;
use App\Enums\MeasurementSource;
use App\Enums\RoleName;
use App\Events\BabyWeightDropped;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\GrowthMeasurement;
use App\Models\User;
use App\Notifications\BabyWeightDroppedNotification;
use App\Services\Access\ScopeResolver;
use App\Services\Settings;
use Illuminate\Support\Carbon;

class GrowthService
{
    public function __construct(
        private GrowthStandardService $standards,
        private ScopeResolver $scope,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Baby $baby, array $data): GrowthMeasurement
    {
        if ($baby->birth_outcome !== BirthOutcome::LiveBirth || $baby->status === BabyStatus::NotApplicable) {
            throw new DomainException(__('babies.growth_live_only'));
        }
        if (! $baby->mother->hasDataStorageConsent()) {
            throw new DomainException(__('mothers.no_health_consent'));
        }

        $hasMeasurement = collect(['weight_kg', 'length_cm', 'head_circumference_cm', 'muac_cm'])
            ->contains(fn (string $field) => isset($data[$field]) && $data[$field] !== '' && $data[$field] !== null);
        if (! $hasMeasurement) {
            throw new DomainException(__('babies.measurement_required'));
        }

        $this->assertRange($data, 'weight_kg', 0.3, 30, __('babies.weight_range'));
        $this->assertRange($data, 'length_cm', 25, 120, __('babies.length_range'));
        $this->assertRange($data, 'head_circumference_cm', 20, 60, __('babies.head_growth_range'));
        $this->assertRange($data, 'muac_cm', 5, 25, __('babies.muac_range'));

        $measuredOn = Carbon::parse($data['measured_on'])->startOfDay();
        if ($measuredOn->lt($baby->birth_date) || $measuredOn->isFuture()) {
            throw new DomainException(__('babies.measured_on_invalid'));
        }

        $source = $data['source'] ?? MeasurementSource::Card->value;
        if (($source === MeasurementSource::ProjectVisit->value || $source === MeasurementSource::ProjectVisit) && empty($data['measured_by'])) {
            throw new DomainException(__('babies.measured_by_required'));
        }

        $ageDays = (int) $baby->birth_date->diffInDays($measuredOn);
        $weight = isset($data['weight_kg']) && $data['weight_kg'] !== '' ? (float) $data['weight_kg'] : null;
        $length = isset($data['length_cm']) && $data['length_cm'] !== '' ? (float) $data['length_cm'] : null;
        $sex = $baby->sex instanceof BabySex ? $baby->sex : BabySex::from((string) $baby->sex);

        $wfa = $weight !== null ? $this->standards->zScore(GrowthIndicator::WeightForAge, $sex, $weight, $ageDays) : null;
        $lfa = $length !== null ? $this->standards->zScore(GrowthIndicator::LengthForAge, $sex, $length, $ageDays) : null;
        $wfl = null;
        if ($weight !== null && $length !== null) {
            $indicator = $ageDays < 731 ? GrowthIndicator::WeightForLength : GrowthIndicator::WeightForHeight;
            $wfl = $this->standards->zScore($indicator, $sex, $weight, null, $length);
        }

        $previous = $baby->growthMeasurements()
            ->whereNotNull('weight_kg')
            ->whereDate('measured_on', '<', $measuredOn->toDateString())
            ->orderByDesc('measured_on')
            ->first();

        $measurement = GrowthMeasurement::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'baby_id' => $baby->id,
            'measured_on' => $measuredOn->toDateString(),
            'age_days' => $ageDays,
            'weight_kg' => $weight,
            'length_cm' => $length,
            'head_circumference_cm' => $data['head_circumference_cm'] ?? null,
            'muac_cm' => $data['muac_cm'] ?? null,
            'source' => $source,
            'measured_by' => $data['measured_by'] ?? null,
            'weight_for_age_z' => $wfa,
            'length_for_age_z' => $lfa,
            'weight_for_length_z' => $wfl,
            'notes' => $data['notes'] ?? null,
            'visit_id' => $data['visit_id'] ?? null,
        ]);

        $dropAfter = (int) Settings::get('growth.weight_drop_after_days', 14);
        if ($weight !== null && $previous && $ageDays > $dropAfter && $weight < (float) $previous->weight_kg) {
            $warning = __('babies.weight_dropped', ['date' => $previous->measured_on->toDateString()]);
            $measurement->warnings = [$warning];
            event(new BabyWeightDropped($measurement->id));
            $this->notifyWeightDrop($baby, $previous->measured_on->toDateString());
        }

        return $measurement;
    }

    /**
     * @return array{weight_for_age: ?string, length_for_age: ?string, weight_for_length: ?string}
     */
    public function flags(GrowthMeasurement $measurement): array
    {
        return [
            'weight_for_age' => $this->standards->flag($measurement->weight_for_age_z !== null ? (float) $measurement->weight_for_age_z : null),
            'length_for_age' => $this->standards->flag($measurement->length_for_age_z !== null ? (float) $measurement->length_for_age_z : null),
            'weight_for_length' => $this->standards->flag($measurement->weight_for_length_z !== null ? (float) $measurement->weight_for_length_z : null),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertRange(array $data, string $field, float $min, float $max, string $message): void
    {
        if (! isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
            return;
        }
        $value = (float) $data[$field];
        if ($value < $min || $value > $max) {
            throw new DomainException($message);
        }
    }

    private function notifyWeightDrop(Baby $baby, string $previousDate): void
    {
        $notification = new BabyWeightDroppedNotification($baby, $previousDate);
        $baby->mother->assignedMidwives()->get()->each(fn (User $midwife) => $midwife->notify($notification));
        User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => in_array($baby->mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true))
            ->each(fn (User $supervisor) => $supervisor->notify($notification));
    }
}

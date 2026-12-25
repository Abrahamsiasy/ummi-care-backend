<?php

namespace App\Services\Mothers;

use App\Enums\EddMethod;
use App\Enums\PregnancyStatus;
use App\Events\PregnancyCreated;
use App\Events\PregnancyDatesChanged;
use App\Events\PregnancyStatusChanged;
use App\Exceptions\ActivePregnancyExists;
use App\Exceptions\DomainException;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Services\Settings;
use Illuminate\Support\Carbon;

class PregnancyService
{
    public function __construct(private RiskAssessmentService $risk) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Mother $mother, array $data): Pregnancy
    {
        $alreadyDelivered = (bool) ($data['already_delivered'] ?? false);

        if ($alreadyDelivered && empty($data['outcome_date']) && empty($data['delivery_date'])) {
            throw new DomainException(__('mothers.outcome_date_required'));
        }

        if (! $alreadyDelivered && $mother->pregnancies()->where('status', PregnancyStatus::Active)->exists()) {
            throw new ActivePregnancyExists;
        }

        $payload = $this->normaliseDates($data, $mother->registration_date);
        $historyCount = (int) ($mother->obstetricHistory?->previous_pregnancies_count ?? 0);
        $earlier = $mother->pregnancies()->count();

        $pregnancy = Pregnancy::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'mother_id' => $mother->id,
            'pregnancy_number' => $historyCount + $earlier + 1,
            'lmp_date' => $payload['lmp_date'],
            'lmp_certain' => (bool) ($data['lmp_certain'] ?? false),
            'edd_date' => $payload['edd_date'],
            'edd_method' => $payload['edd_method'],
            'gestation_weeks_at_registration' => $payload['gestation_weeks'],
            'fetuses_count' => (int) ($data['fetuses_count'] ?? 1),
            'planned_delivery_place' => $data['planned_delivery_place'] ?? 'undecided',
            'planned_facility_id' => $data['planned_facility_id'] ?? null,
            'status' => $alreadyDelivered ? PregnancyStatus::Delivered : PregnancyStatus::Active,
            'outcome_date' => $alreadyDelivered ? ($data['outcome_date'] ?? $data['delivery_date'] ?? null) : null,
            'notes' => $data['notes'] ?? null,
        ]);

        if (! $alreadyDelivered) {
            event(new PregnancyCreated($pregnancy->id));
        }

        $this->risk->assess($pregnancy->fresh());

        return $pregnancy->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Pregnancy $pregnancy, array $data): Pregnancy
    {
        $oldEdd = $pregnancy->edd_date?->toDateString();
        $oldLmp = $pregnancy->lmp_date?->toDateString();
        $payload = $this->normaliseDates(array_merge($pregnancy->only(['lmp_date', 'edd_date', 'edd_method']), $data), $pregnancy->mother->registration_date);

        $pregnancy->update([
            'lmp_date' => $payload['lmp_date'],
            'edd_date' => $payload['edd_date'],
            'edd_method' => $payload['edd_method'],
            'lmp_certain' => array_key_exists('lmp_certain', $data) ? (bool) $data['lmp_certain'] : $pregnancy->lmp_certain,
            'fetuses_count' => $data['fetuses_count'] ?? $pregnancy->fetuses_count,
            'planned_delivery_place' => $data['planned_delivery_place'] ?? $pregnancy->planned_delivery_place,
            'planned_facility_id' => $data['planned_facility_id'] ?? $pregnancy->planned_facility_id,
            'notes' => $data['notes'] ?? $pregnancy->notes,
        ]);

        if ($oldEdd !== $pregnancy->edd_date?->toDateString() || $oldLmp !== $pregnancy->lmp_date?->toDateString()) {
            event(new PregnancyDatesChanged($pregnancy->id));
        }

        $this->risk->assess($pregnancy->fresh());

        return $pregnancy->fresh();
    }

    public function changeStatus(Pregnancy $pregnancy, PregnancyStatus $to, ?string $reason = null, ?string $outcomeDate = null): Pregnancy
    {
        $from = $pregnancy->status;
        $allowed = [
            PregnancyStatus::Active->value => [PregnancyStatus::EndedEarly, PregnancyStatus::TransferredOut, PregnancyStatus::LostToFollowUp, PregnancyStatus::Delivered],
            PregnancyStatus::LostToFollowUp->value => [PregnancyStatus::Active],
        ];

        if (! in_array($to, $allowed[$from->value] ?? [], true)) {
            throw new DomainException(__('mothers.pregnancy_transition_denied'));
        }

        if ($to === PregnancyStatus::EndedEarly && ! $reason) {
            throw new DomainException(__('mothers.ended_reason_required'));
        }

        if ($to !== PregnancyStatus::Active && ! $outcomeDate) {
            throw new DomainException(__('mothers.outcome_date_required'));
        }

        $pregnancy->update([
            'status' => $to,
            'ended_reason' => $to === PregnancyStatus::EndedEarly ? $reason : $pregnancy->ended_reason,
            'outcome_date' => $to === PregnancyStatus::Active ? null : $outcomeDate,
        ]);

        event(new PregnancyStatusChanged($pregnancy->id, $from, $to));

        return $pregnancy->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{lmp_date: ?string, edd_date: string, edd_method: string, gestation_weeks: int}
     */
    public function normaliseDates(array $data, mixed $registrationDate): array
    {
        $lmp = $data['lmp_date'] ?? null;
        $edd = $data['edd_date'] ?? null;
        $method = $data['edd_method'] ?? null;
        $eddDays = (int) Settings::get('pregnancy.edd_days_from_lmp', 280);
        $maxWeeks = (int) Settings::get('pregnancy.max_gestation_weeks', 45);

        if (! $lmp && ! $edd) {
            throw new DomainException(__('mothers.lmp_or_edd_required'));
        }

        if ($lmp) {
            $lmpDate = Carbon::parse($lmp)->startOfDay();
            if ($lmpDate->isFuture()) {
                throw new DomainException(__('mothers.lmp_in_future'));
            }
            if ($lmpDate->lt(now()->subWeeks($maxWeeks))) {
                throw new DomainException(__('mothers.lmp_too_old'));
            }
            if (! $edd || ($method === EddMethod::Lmp->value || $method === null || $method === EddMethod::Lmp)) {
                $edd = $lmpDate->copy()->addDays($eddDays)->toDateString();
                $method = EddMethod::Lmp->value;
            }
        }

        $eddDate = Carbon::parse($edd)->startOfDay();
        if ($eddDate->lt(now()->subWeeks(4)) || $eddDate->gt(now()->addWeeks(44))) {
            throw new DomainException(__('mothers.edd_out_of_range'));
        }

        $registration = Carbon::parse($registrationDate)->startOfDay();
        $start = $eddDate->copy()->subDays($eddDays);
        $weeks = (int) floor($start->diffInDays($registration, false) / 7);

        return [
            'lmp_date' => $lmp ? Carbon::parse($lmp)->toDateString() : null,
            'edd_date' => $eddDate->toDateString(),
            'edd_method' => $method ?: EddMethod::MotherEstimate->value,
            'gestation_weeks' => max(0, $weeks),
        ];
    }
}

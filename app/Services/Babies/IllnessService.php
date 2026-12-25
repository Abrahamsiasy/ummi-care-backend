<?php

namespace App\Services\Babies;

use App\Enums\BabyStatus;
use App\Enums\BirthOutcome;
use App\Enums\IllnessOutcome;
use App\Exceptions\DomainException;
use App\Models\Baby;
use App\Models\Illness;
use App\Models\IllnessType;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IllnessService
{
    public function __construct(private BabyService $babies) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Baby $baby, array $data, User $by): Illness
    {
        if ($baby->birth_outcome !== BirthOutcome::LiveBirth) {
            throw new DomainException(__('babies.illness_live_only'));
        }
        if (! $baby->mother->hasDataStorageConsent()) {
            throw new DomainException(__('mothers.no_health_consent'));
        }

        $type = IllnessType::query()->findOrFail($data['illness_type_id']);
        if ($type->code === 'other' && blank($data['other_name'] ?? null)) {
            throw new DomainException(__('mothers.other_name_required'));
        }

        $onset = Carbon::parse($data['onset_date'])->startOfDay();
        if ($onset->lt($baby->birth_date) || $onset->isFuture()) {
            throw new DomainException(__('babies.onset_invalid'));
        }

        $outcome = IllnessOutcome::from($data['outcome'] ?? IllnessOutcome::Ongoing->value);
        if ($outcome === IllnessOutcome::Recovered && empty($data['resolved_date'])) {
            throw new DomainException(__('babies.resolved_date_required'));
        }

        if ($outcome === IllnessOutcome::Died && $baby->status !== BabyStatus::Died && empty($data['death_date'])) {
            throw new DomainException(__('babies.illness_died_needs_status'));
        }

        return DB::transaction(function () use ($baby, $data, $by, $outcome): Illness {
            $illness = Illness::query()->create([
                'uuid' => $data['uuid'] ?? null,
                'baby_id' => $baby->id,
                'illness_type_id' => $data['illness_type_id'],
                'other_name' => $data['other_name'] ?? null,
                'onset_date' => $data['onset_date'],
                'severity' => $data['severity'],
                'symptoms' => $data['symptoms'] ?? null,
                'treatment' => $data['treatment'] ?? null,
                'treated_at' => $data['treated_at'],
                'outcome' => $outcome,
                'resolved_date' => $data['resolved_date'] ?? null,
                'visit_id' => $data['visit_id'] ?? null,
                'referral_id' => $data['referral_id'] ?? null,
            ]);

            if ($outcome === IllnessOutcome::Died && $baby->fresh()->status !== BabyStatus::Died) {
                $this->babies->changeStatus($baby->fresh(), BabyStatus::Died, [
                    'death_date' => $data['death_date'],
                    'death_cause' => $data['death_cause'] ?? null,
                ], $by);
            }

            return $illness;
        });
    }
}

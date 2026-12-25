<?php

namespace App\Services\Mothers;

use App\Enums\RecordStatus;
use App\Enums\RiskLevel;
use App\Enums\RiskSource;
use App\Enums\RoleName;
use App\Events\MotherBecameHighRisk;
use App\Events\MotherNoLongerHighRisk;
use App\Exceptions\DomainException;
use App\Models\Mother;
use App\Models\MotherRiskFactor;
use App\Models\Pregnancy;
use App\Models\RiskFactor;
use App\Models\User;
use App\Notifications\MotherBecameHighRiskNotification;
use App\Services\Access\ScopeResolver;
use Illuminate\Support\Carbon;

class RiskAssessmentService
{
    public function __construct(private ScopeResolver $scope) {}

    public function assess(Pregnancy $pregnancy): Pregnancy
    {
        $pregnancy->load(['mother.obstetricHistory', 'mother.conditions.type', 'riskFactors.factor']);
        $mother = $pregnancy->mother;
        $wasHigh = $pregnancy->risk_level === RiskLevel::High;

        $activeFactors = RiskFactor::query()->where('is_active', true)->get();
        $trueIds = [];

        foreach ($activeFactors as $factor) {
            if (! $factor->rule_key || $factor->rule_params === null) {
                // TODO TC-37: age and parity params stay null until the clinical lead sets them.
                continue;
            }

            if ($this->ruleMatches($factor, $pregnancy, $mother)) {
                $trueIds[] = $factor->id;
                MotherRiskFactor::query()->firstOrCreate(
                    ['pregnancy_id' => $pregnancy->id, 'risk_factor_id' => $factor->id],
                    ['source' => RiskSource::Auto],
                );
            }
        }

        MotherRiskFactor::query()
            ->where('pregnancy_id', $pregnancy->id)
            ->where('source', RiskSource::Auto)
            ->whereNotIn('risk_factor_id', $trueIds ?: [0])
            ->each(fn (MotherRiskFactor $row) => $row->delete());

        if ($pregnancy->risk_source !== RiskSource::Manual) {
            $high = $pregnancy->riskFactors()->with('factor')->get()
                ->contains(fn (MotherRiskFactor $row) => (bool) $row->factor?->makes_high_risk);
            $pregnancy->update([
                'risk_level' => $high ? RiskLevel::High : RiskLevel::Normal,
                'risk_reviewed_at' => now(),
            ]);
        }

        $pregnancy->refresh();
        $mother->update([
            'is_high_risk' => $pregnancy->status->value === 'active' && $pregnancy->risk_level === RiskLevel::High,
        ]);

        $isHigh = $pregnancy->risk_level === RiskLevel::High;
        if (! $wasHigh && $isHigh) {
            event(new MotherBecameHighRisk($mother->id));
            $this->notifyHighRisk($mother->fresh());
        }
        if ($wasHigh && ! $isHigh) {
            event(new MotherNoLongerHighRisk($mother->id));
        }

        return $pregnancy;
    }

    public function override(Pregnancy $pregnancy, RiskLevel $level, string $reason, User $by): Pregnancy
    {
        if ($level === RiskLevel::Normal) {
            $autoHigh = $this->autoWouldBeHigh($pregnancy);
            if ($autoHigh && ! $by->hasRoleName(RoleName::Supervisor) && ! $by->hasRoleName(RoleName::ClinicalLead) && ! $by->hasRoleName(RoleName::SuperAdmin)) {
                throw new DomainException(__('mothers.cannot_lower_risk'), 403);
            }
        }

        $pregnancy->update([
            'risk_level' => $level,
            'risk_source' => RiskSource::Manual,
            'risk_override_reason' => $reason,
            'risk_overridden_by' => $by->id,
            'risk_reviewed_at' => now(),
        ]);

        $pregnancy->mother->update([
            'is_high_risk' => $pregnancy->status->value === 'active' && $level === RiskLevel::High,
        ]);

        return $this->assess($pregnancy->fresh());
    }

    public function returnToAutomatic(Pregnancy $pregnancy): Pregnancy
    {
        $pregnancy->update([
            'risk_source' => RiskSource::Auto,
            'risk_override_reason' => null,
            'risk_overridden_by' => null,
        ]);

        return $this->assess($pregnancy->fresh());
    }

    /**
     * @return list<string>
     */
    public function switchedOffRules(): array
    {
        return RiskFactor::query()
            ->where('is_active', true)
            ->whereNotNull('rule_key')
            ->whereNull('rule_params')
            ->pluck('name')
            ->all();
    }

    private function autoWouldBeHigh(Pregnancy $pregnancy): bool
    {
        $pregnancy->load(['mother.obstetricHistory', 'mother.conditions.type', 'riskFactors.factor']);
        $mother = $pregnancy->mother;
        $trueIds = [];

        foreach (RiskFactor::query()->where('is_active', true)->get() as $factor) {
            if (! $factor->rule_key || $factor->rule_params === null) {
                continue;
            }
            if ($this->ruleMatches($factor, $pregnancy, $mother)) {
                $trueIds[] = $factor->id;
            }
        }

        $manualHigh = $pregnancy->riskFactors()->with('factor')->get()
            ->contains(fn (MotherRiskFactor $row) => $row->source === RiskSource::Manual && (bool) $row->factor?->makes_high_risk);

        $autoHigh = RiskFactor::query()->whereIn('id', $trueIds ?: [0])->where('makes_high_risk', true)->exists();

        return $autoHigh || $manualHigh;
    }

    private function ruleMatches(RiskFactor $factor, Pregnancy $pregnancy, Mother $mother): bool
    {
        $params = $factor->rule_params ?? [];
        $history = $mother->obstetricHistory;
        $age = $mother->ageYears();

        return match ($factor->rule_key) {
            'age_below' => $age !== null && isset($params['years']) && $age < (int) $params['years'],
            'age_above' => $age !== null && isset($params['years']) && $age > (int) $params['years'],
            'previous_csections_at_least' => $history && $history->caesarean_count >= (int) ($params['count'] ?? 0),
            'previous_stillbirths_or_neonatal_deaths_at_least' => $history && ($history->stillbirths_count + $history->neonatal_deaths_count) >= (int) ($params['count'] ?? 0),
            'parity_at_least' => $history && $history->previous_births_count >= (int) ($params['count'] ?? 0),
            'birth_interval_months_below' => $this->shortBirthGap($history?->last_delivery_date, $pregnancy->lmp_date, (int) ($params['months'] ?? 0)),
            'has_condition' => $mother->conditions()
                ->where('status', RecordStatus::Active)
                ->whereHas('type', fn ($q) => $q->whereIn('code', $params['condition_codes'] ?? []))
                ->exists(),
            'multiple_pregnancy' => $pregnancy->fetuses_count > 1,
            default => false,
        };
    }

    private function shortBirthGap(mixed $lastDelivery, mixed $lmp, int $months): bool
    {
        if (! $lastDelivery || ! $lmp || $months <= 0) {
            return false;
        }

        return Carbon::parse($lastDelivery)->diffInMonths(Carbon::parse($lmp)) < $months;
    }

    private function notifyHighRisk(Mother $mother): void
    {
        $recipients = $mother->activeMidwifeAssignments()->with('midwife')->get()->pluck('midwife');
        $supervisors = User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => in_array($mother->facility_id, $this->scope->facilityIdsFor($supervisor) ?? [], true));

        $recipients->merge($supervisors)->unique('id')->each(
            fn (User $user) => $user->notify(new MotherBecameHighRiskNotification($mother))
        );
    }
}

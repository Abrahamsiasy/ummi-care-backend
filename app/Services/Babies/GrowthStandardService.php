<?php

namespace App\Services\Babies;

use App\Enums\BabySex;
use App\Enums\GrowthIndicator;
use App\Models\GrowthStandard;

class GrowthStandardService
{
    public function zScore(GrowthIndicator $indicator, BabySex $sex, float $value, ?int $ageDays = null, ?float $lengthCm = null): ?float
    {
        if ($sex === BabySex::Undetermined) {
            return null;
        }

        $row = $this->lookup($indicator, $sex, $ageDays, $lengthCm);
        if ($row === null || $row->m == 0.0 || $row->s == 0.0) {
            return null;
        }

        return round($this->lms($value, $row->l, $row->m, $row->s), 2);
    }

    public function flag(?float $z): ?string
    {
        if ($z === null) {
            return null;
        }
        if ($z < -3) {
            return 'very_low';
        }
        if ($z < -2) {
            return 'low';
        }

        return null;
    }

    /**
     * @return list<array{age_days: int, median: float, minus2: float, minus3: float}>
     */
    public function weightForAgeCurve(BabySex $sex, int $maxAgeDays = 365): array
    {
        if ($sex === BabySex::Undetermined) {
            return [];
        }

        $points = [];
        $rows = GrowthStandard::query()
            ->where('indicator', GrowthIndicator::WeightForAge)
            ->where('sex', $sex)
            ->whereNotNull('age_days')
            ->where('age_days', '<=', $maxAgeDays)
            ->where(function ($query): void {
                $query->where('age_days', 0)->orWhereRaw('age_days % 30 = 0');
            })
            ->orderBy('age_days')
            ->get();

        foreach ($rows as $row) {
            $points[] = [
                'age_days' => (int) $row->age_days,
                'median' => round($row->m, 2),
                'minus2' => round($this->valueAtZ(-2, $row->l, $row->m, $row->s), 2),
                'minus3' => round($this->valueAtZ(-3, $row->l, $row->m, $row->s), 2),
            ];
        }

        return $points;
    }

    public function lms(float $value, float $l, float $m, float $s): float
    {
        if (abs($l) < 0.0000001) {
            return log($value / $m) / $s;
        }

        return ((($value / $m) ** $l) - 1) / ($l * $s);
    }

    public function valueAtZ(float $z, float $l, float $m, float $s): float
    {
        if (abs($l) < 0.0000001) {
            return $m * exp($s * $z);
        }

        return $m * ((1 + $l * $s * $z) ** (1 / $l));
    }

    private function lookup(GrowthIndicator $indicator, BabySex $sex, ?int $ageDays, ?float $lengthCm): ?GrowthStandard
    {
        $query = GrowthStandard::query()
            ->where('indicator', $indicator)
            ->where('sex', $sex);

        if ($lengthCm !== null) {
            $rounded = round($lengthCm, 1);

            return $query->where('length_cm', $rounded)->first()
                ?? $query->orderByRaw('abs(length_cm - ?)', [$rounded])->first();
        }

        if ($ageDays === null) {
            return null;
        }

        return $query->where('age_days', $ageDays)->first()
            ?? $query->orderByRaw('abs(age_days - ?)', [$ageDays])->first();
    }
}

<?php

namespace App\Services;

use App\Models\User;

class ReportPrivacy
{
    public function __construct(private DashboardScope $scope) {}

    public function threshold(): int
    {
        return max(1, (int) Settings::get('reports.small_number_suppression', 5));
    }

    public function suppress(User $user, int|float|null $count): int|float|string|null
    {
        if ($count === null) {
            return null;
        }

        if (! $this->scope->isPartner($user)) {
            return $count;
        }

        if ((int) $count > 0 && (int) $count < $this->threshold()) {
            return '<'.$this->threshold();
        }

        return $count;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $countKeys
     * @return array<string, mixed>
     */
    public function suppressRow(User $user, array $row, array $countKeys): array
    {
        foreach ($countKeys as $key) {
            if (array_key_exists($key, $row) && is_numeric($row[$key])) {
                $row[$key] = $this->suppress($user, $row[$key] + 0);
            }
        }

        return $row;
    }

    public function hideRestricted(User $user): bool
    {
        return ! $this->scope->canSeeRestrictedCounts($user);
    }
}

<?php

namespace App\Policies;

use App\Enums\ReportKey;
use App\Enums\RoleName;
use App\Models\User;
use App\Services\DashboardScope;

class ReportPolicy
{
    public function __construct(private DashboardScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $this->scope->canViewReports($user);
    }

    public function view(User $user, ReportKey $key): bool
    {
        if (! $this->scope->canViewReports($user)) {
            return false;
        }

        if ($user->hasRoleName(RoleName::PartnerViewer)) {
            return $key === ReportKey::PartnerMonthly || $key->isCoverage();
        }

        return $key !== ReportKey::PartnerMonthly;
    }

    public function export(User $user, ReportKey $key): bool
    {
        return $user->can('reports.export') && $this->view($user, $key);
    }
}

<?php

namespace App\Policies;

use App\Models\ReportExport;
use App\Models\User;
use App\Services\DashboardScope;

class ReportExportPolicy
{
    public function __construct(private DashboardScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('reports.export');
    }

    public function view(User $user, ReportExport $export): bool
    {
        return $user->can('reports.export') && $export->user_id === $user->id;
    }

    public function download(User $user, ReportExport $export): bool
    {
        return $this->view($user, $export) && $export->isDownloadable();
    }

    public function create(User $user): bool
    {
        return $user->can('reports.export') && $this->scope->canViewReports($user);
    }
}

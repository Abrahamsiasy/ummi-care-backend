<?php

namespace App\Http\Controllers;

use App\Services\DashboardHomeLists;
use App\Services\DashboardKpiService;
use App\Services\DashboardScope;
use App\Support\DashboardFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardScope $scope,
        private DashboardKpiService $kpis,
        private DashboardHomeLists $lists,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->scope->canViewHome($user), 403);

        $filters = DashboardFilters::fromRequest($request);

        return view('dashboard.index', [
            'filters' => $filters,
            'cards' => $this->kpis->cards($user, $filters),
            'lists' => $this->lists->lists($user, $filters),
            'facilities' => $this->scope->facilitiesForFilter($user),
            'areas' => $this->scope->areasForFilter($user),
            'partner' => $this->scope->isPartner($user),
            'identifiable' => $this->scope->canSeeIdentifiable($user) || $user->can('mothers.view'),
            'canExport' => $user->can('reports.export'),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\ExportFormat;
use App\Enums\ReportKey;
use App\Enums\RoleName;
use App\Policies\ReportPolicy;
use App\Services\DashboardScope;
use App\Services\ReportExportService;
use App\Services\ReportQueryService;
use App\Support\DashboardFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private DashboardScope $scope,
        private ReportQueryService $reports,
        private ReportExportService $exports,
        private ReportPolicy $policy,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->scope->canViewReports($request->user()), 403);

        $user = $request->user();
        $keys = $user->hasRoleName(RoleName::PartnerViewer)
            ? [ReportKey::AncCoverage, ReportKey::PostnatalCoverage, ReportKey::PartnerMonthly]
            : array_values(array_filter(ReportKey::cases(), fn (ReportKey $key) => $key !== ReportKey::PartnerMonthly));

        return view('reports.index', [
            'keys' => $keys,
            'filters' => DashboardFilters::fromRequest($request),
            'facilities' => $this->scope->facilitiesForFilter($user),
            'areas' => $this->scope->areasForFilter($user),
            'partner' => $this->scope->isPartner($user),
        ]);
    }

    public function show(Request $request, string $report): View
    {
        $key = ReportKey::from($report);
        abort_unless($this->policy->view($request->user(), $key), 403);

        $filters = DashboardFilters::fromRequest($request);
        $data = $this->reports->run($request->user(), $key, $filters);

        return view('reports.show', [
            'key' => $key,
            'report' => $data,
            'filters' => $filters,
            'facilities' => $this->scope->facilitiesForFilter($request->user()),
            'areas' => $this->scope->areasForFilter($request->user()),
            'canExport' => $this->policy->export($request->user(), $key),
            'partner' => $this->scope->isPartner($request->user()),
        ]);
    }

    public function export(Request $request, string $report): RedirectResponse
    {
        $key = ReportKey::from($report);
        abort_unless($this->policy->export($request->user(), $key), 403);

        $format = ExportFormat::tryFrom($request->string('format', 'csv')->toString()) ?? ExportFormat::Csv;
        if ($this->scope->isPartner($request->user()) && $format === ExportFormat::Xlsx) {
            $format = ExportFormat::Csv;
        }
        if (! $this->scope->isPartner($request->user()) && $format === ExportFormat::Pdf) {
            $format = ExportFormat::Csv;
        }

        $filters = DashboardFilters::fromRequest($request);
        $this->exports->queue($request->user(), $key, $filters, $format);

        return redirect()->route('reports.exports.index')->with('success', __('reports.export_queued'));
    }

    public function partner(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRoleName(RoleName::PartnerViewer), 403);
        abort_unless($this->policy->export($request->user(), ReportKey::PartnerMonthly), 403);

        $month = $request->string('month', now()->format('Y-m'))->toString();
        $filters = DashboardFilters::forMonth($month);
        $format = ExportFormat::tryFrom($request->string('format', 'pdf')->toString()) ?? ExportFormat::Pdf;
        if (! in_array($format, [ExportFormat::Pdf, ExportFormat::Csv], true)) {
            $format = ExportFormat::Pdf;
        }

        $this->exports->queue($request->user(), ReportKey::PartnerMonthly, $filters, $format);

        return redirect()->route('reports.exports.index')->with('success', __('reports.export_queued'));
    }
}

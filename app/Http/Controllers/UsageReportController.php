<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsageReportRequest;
use App\Models\Organisation;
use App\Services\UsageReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsageReportController extends Controller
{
    public function __construct(private UsageReportService $usage) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Organisation::class);

        $report = null;
        if ($request->filled('organisation_id') && $request->filled('month')) {
            $validated = $request->validate([
                'organisation_id' => ['required', 'exists:organisations,id'],
                'month' => ['required', 'date_format:Y-m'],
            ]);
            $organisation = Organisation::query()->findOrFail($validated['organisation_id']);
            $report = $this->usage->build($organisation, $validated['month']);
        }

        return view('settings.usage.index', [
            'organisations' => Organisation::query()->orderBy('name')->get(),
            'report' => $report,
            'month' => $request->string('month')->toString() ?: now(config('app.display_timezone', 'Africa/Juba'))->format('Y-m'),
            'organisationId' => $request->input('organisation_id'),
        ]);
    }

    public function csv(UsageReportRequest $request): StreamedResponse
    {
        $report = $this->report($request);
        $csv = $this->usage->csv($report);
        $filename = 'usage-'.$report['organisation']->id.'-'.$report['month'].'.csv';

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function pdf(UsageReportRequest $request): Response
    {
        $report = $this->report($request);
        $this->usage->auditExport($report, 'pdf');

        $pdf = Pdf::loadView('settings.usage.pdf', [
            'report' => $report,
            'headers' => $this->usage->headers(),
            'row' => $this->usage->exportRow($report),
        ]);

        return $pdf->download('usage-'.$report['organisation']->id.'-'.$report['month'].'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function report(UsageReportRequest $request): array
    {
        $organisation = Organisation::query()->findOrFail($request->integer('organisation_id'));

        return $this->usage->build($organisation, $request->string('month')->toString());
    }
}

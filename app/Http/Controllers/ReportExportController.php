<?php

namespace App\Http\Controllers;

use App\Models\ReportExport;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportController extends Controller
{
    public function __construct(private ReportExportService $exports) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ReportExport::class);

        $exports = ReportExport::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(20);

        return view('reports.exports', ['exports' => $exports]);
    }

    public function download(Request $request, ReportExport $export): BinaryFileResponse
    {
        $this->authorize('download', $export);

        $path = $this->exports->downloadPath($export);
        abort_unless($path, 404);

        return response()->download($path, $export->report_key->value.'.'.$export->format()->value);
    }
}

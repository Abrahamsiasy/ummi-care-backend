<?php

namespace App\Http\Controllers;

use App\Enums\DocumentVerificationStatus;
use App\Models\StaffDocument;
use App\Services\Access\ScopeResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpiringDocumentController extends Controller
{
    public function __construct(private ScopeResolver $scope) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('staff_documents.verify'), 403);

        $documents = StaffDocument::query()
            ->with(['profile.user', 'type'])
            ->whereNotNull('expiry_date')
            ->where(function ($query): void {
                $query->whereDate('expiry_date', '<=', now()->addDays(60))
                    ->orWhere('verification_status', DocumentVerificationStatus::Expired);
            })
            ->orderBy('expiry_date')
            ->get()
            ->filter(fn (StaffDocument $document) => $this->scope->canSeeStaff($request->user(), $document->profile->user));

        return view('staff.expiring', ['documents' => $documents]);
    }
}

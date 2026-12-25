<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStaffDocumentRequest;
use App\Models\StaffDocument;
use App\Models\User;
use App\Services\StaffDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StaffDocumentController extends Controller
{
    public function __construct(private StaffDocumentService $documents) {}

    public function store(StoreStaffDocumentRequest $request, User $staff): RedirectResponse
    {
        $self = $request->user()->id === $staff->id;
        abort_unless(
            $request->user()->can('create', [StaffDocument::class, $staff]),
            403,
        );

        $this->documents->upload(
            $staff->staffProfile,
            $request->validated(),
            $request->file('file'),
            $request->user(),
            $self && ! $request->user()->can('staff_documents.manage'),
        );

        return back()->with('success', __('staff.saved'));
    }

    public function download(StaffDocument $document)
    {
        $this->authorize('download', $document);
        $path = $this->documents->download($document);

        return response()->download($path, $document->file_original_name);
    }

    public function verify(Request $request, StaffDocument $document): RedirectResponse
    {
        $this->authorize('verify', $document);
        $this->documents->verify($document, $request->user());

        return back()->with('success', __('staff.verified'));
    }

    public function reject(Request $request, StaffDocument $document): RedirectResponse
    {
        $this->authorize('verify', $document);
        $request->validate(['rejection_reason' => ['required', 'string', 'max:255']]);
        $this->documents->reject($document, $request->user(), $request->string('rejection_reason')->toString());

        return back()->with('success', __('staff.rejected'));
    }
}

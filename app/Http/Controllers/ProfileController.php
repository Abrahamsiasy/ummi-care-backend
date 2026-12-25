<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStaffDocumentRequest;
use App\Models\StaffDocument;
use App\Models\StaffDocumentType;
use App\Services\Settings;
use App\Services\StaffDocumentService;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private StaffService $staff,
        private StaffDocumentService $documents,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user()->load(['staffProfile.documents.type', 'staffProfile.cadre', 'roles']);

        return view('staff.profile', [
            'staff' => $user,
            'types' => StaffDocumentType::query()->where('is_active', true)->orderBy('name')->get(),
            'licenceInvalid' => $this->documents->licenceIsInvalid($user),
            'allowSelfUpload' => (bool) Settings::get('staff.allow_self_upload', true),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);
        $this->staff->changePassword($request->user(), $data['password']);

        return redirect()->route('dashboard')->with('success', __('staff.password_changed'));
    }

    public function uploadDocument(StoreStaffDocumentRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('create', [StaffDocument::class, $user]), 403);
        abort_unless($user->staffProfile, 404);

        $this->documents->upload($user->staffProfile, $request->validated(), $request->file('file'), $user, true);

        return back()->with('success', __('staff.saved'));
    }
}

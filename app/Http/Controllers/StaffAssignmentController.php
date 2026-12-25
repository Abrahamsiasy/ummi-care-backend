<?php

namespace App\Http\Controllers;

use App\Models\StaffAssignment;
use App\Models\User;
use App\Services\StaffAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StaffAssignmentController extends Controller
{
    public function __construct(private StaffAssignmentService $assignments) {}

    public function store(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('update', $staff);
        $data = $request->validate([
            'facility_id' => ['nullable', 'exists:facilities,id'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'is_primary' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $data['is_primary'] = $request->boolean('is_primary');
        $this->assignments->assign($staff, $data);

        return back()->with('success', __('staff.saved'));
    }

    public function end(StaffAssignment $assignment): RedirectResponse
    {
        $this->authorize('update', $assignment->user);
        $this->assignments->end($assignment);

        return back()->with('success', __('staff.assignment_ended'));
    }
}

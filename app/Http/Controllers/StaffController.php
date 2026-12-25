<?php

namespace App\Http\Controllers;

use App\Enums\ComplianceStatus;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Http\Requests\StoreStaffRequest;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\Language;
use App\Models\PartnerOrganization;
use App\Models\StaffCadre;
use App\Models\StaffDocumentType;
use App\Models\User;
use App\Services\Access\ScopeResolver;
use App\Services\StaffDocumentService;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        private StaffService $staff,
        private StaffDocumentService $documents,
        private ScopeResolver $scope,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with(['roles', 'staffProfile.cadre', 'activeAssignments.facility'])
            ->whereHas('roles', fn ($q) => $q->where('name', '!=', RoleName::Mother->value))
            ->orderBy('name')
            ->get()
            ->filter(fn (User $staff) => $this->scope->canSeeStaff($request->user(), $staff));

        if ($request->filled('role')) {
            $users = $users->filter(fn (User $staff) => $staff->hasRole($request->string('role')->toString()));
        }
        if ($request->filled('cadre_id')) {
            $users = $users->filter(fn (User $staff) => (int) $staff->staffProfile?->cadre_id === (int) $request->input('cadre_id'));
        }
        if ($request->filled('facility_id')) {
            $users = $users->filter(fn (User $staff) => $staff->activeAssignments->contains('facility_id', (int) $request->input('facility_id')));
        }
        if ($request->filled('area_id')) {
            $area = Area::query()->find($request->integer('area_id'));
            $areaIds = $area?->descendantIds() ?? [];
            $users = $users->filter(function (User $staff) use ($areaIds) {
                return $staff->activeAssignments->contains(fn ($assignment) => in_array($assignment->area_id, $areaIds, true));
            });
        }
        if ($request->filled('status')) {
            $users = $users->filter(fn (User $staff) => $staff->status?->value === $request->string('status')->toString());
        }
        if ($request->filled('compliance')) {
            $users = $users->filter(function (User $staff) use ($request) {
                return $staff->staffProfile && $this->documents->complianceFor($staff->staffProfile)->value === $request->string('compliance')->toString();
            });
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $paginator = new LengthAwarePaginator(
            $users->forPage($page, $perPage)->values(),
            $users->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('staff.index', [
            'staff' => $paginator,
            'cadres' => StaffCadre::query()->orderBy('name')->get(),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'areas' => Area::query()->orderBy('name')->get(),
            'roles' => RoleName::cases(),
            'statuses' => UserStatus::cases(),
            'compliance' => ComplianceStatus::cases(),
            'documents' => $this->documents,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('staff.form', $this->formData(new User));
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $result = $this->staff->create($request->validated() + ['invite' => $request->boolean('invite')], $request->user(), $request->file('photo'));

        $redirect = redirect()->route('staff.show', $result['user'])->with('success', __('staff.saved'));

        if ($result['temporary_password']) {
            $redirect->with('temporary_password', $result['temporary_password']);
        }

        return $redirect;
    }

    public function show(Request $request, User $staff): View
    {
        $this->authorize('view', $staff);
        $tab = $request->string('tab', 'profile')->toString();

        if ($tab === 'activity') {
            $this->authorize('audit.view');
        }

        $staff->load(['roles', 'staffProfile.cadre', 'staffProfile.documents.type', 'assignments.facility', 'assignments.area', 'devices']);

        return view('staff.show', [
            'staff' => $staff,
            'tab' => $tab,
            'documents' => $this->documents,
            'types' => StaffDocumentType::query()->where('is_active', true)->orderBy('name')->get(),
            'missingTypes' => $staff->staffProfile ? $this->documents->missingRequiredTypes($staff->staffProfile) : [],
            'licenceInvalid' => $this->documents->licenceIsInvalid($staff),
            'auditRows' => $tab === 'activity'
                ? AuditLog::query()->where('user_id', $staff->id)->latest('created_at')->paginate(20)
                : null,
            'facilities' => Facility::query()->where('status', 'active')->orderBy('name')->get(),
            'areas' => Area::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function edit(User $staff): View
    {
        $this->authorize('update', $staff);

        return view('staff.form', $this->formData($staff->load(['staffProfile', 'roles'])));
    }

    public function update(StoreStaffRequest $request, User $staff): RedirectResponse
    {
        $this->authorize('update', $staff);
        $this->staff->updateAccount($staff, $request->validated(), $request->user());
        if ($staff->staffProfile) {
            $this->staff->updateProfile($staff, $request->validated(), $request->file('photo'));
        }

        return redirect()->route('staff.show', $staff)->with('success', __('staff.saved'));
    }

    public function deactivate(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('deactivate', $staff);
        $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $replacement = $request->filled('replacement_midwife_id')
            ? User::query()->find($request->integer('replacement_midwife_id'))
            : null;
        $this->staff->deactivate($staff, $request->user(), $request->string('reason')->toString(), $replacement);

        return back()->with('success', __('staff.deactivated'));
    }

    public function reactivate(User $staff): RedirectResponse
    {
        $this->authorize('update', $staff);
        $this->staff->reactivate($staff);

        return back()->with('success', __('staff.reactivated'));
    }

    public function unlock(User $staff): RedirectResponse
    {
        $this->authorize('update', $staff);
        $this->staff->unlock($staff);

        return back()->with('success', __('staff.unlocked'));
    }

    public function resetPassword(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('resetPassword', $staff);
        $result = $this->staff->setTemporaryPassword($staff, $request->user());

        return back()
            ->with('success', __('staff.password_reset'))
            ->with('temporary_password', $result['temporary_password']);
    }

    public function photo(User $staff)
    {
        $this->authorize('viewPhoto', $staff);
        $path = $staff->staffProfile?->photo_path;
        abort_unless($path, 404);

        return response()->file(storage_path('app/private/'.$path));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $staff): array
    {
        return [
            'staff' => $staff,
            'roles' => collect(RoleName::cases())->reject(fn (RoleName $role) => $role === RoleName::Mother),
            'cadres' => StaffCadre::query()->where('is_active', true)->orderBy('name')->get(),
            'partners' => PartnerOrganization::query()->orderBy('name')->get(),
            'facilities' => Facility::query()->where('status', 'active')->orderBy('name')->get(),
            'areas' => Area::query()->where('is_active', true)->orderBy('name')->get(),
            'languages' => Language::query()->orderBy('name')->get(),
        ];
    }
}

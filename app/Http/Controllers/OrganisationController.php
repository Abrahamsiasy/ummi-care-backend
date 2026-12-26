<?php

namespace App\Http\Controllers;

use App\Enums\BillingPlan;
use App\Enums\OrganisationStatus;
use App\Http\Requests\StoreOrganisationRequest;
use App\Http\Requests\UpdateOrganisationRequest;
use App\Models\Organisation;
use App\Services\OrganisationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganisationController extends Controller
{
    public function __construct(private OrganisationService $organisations) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Organisation::class);

        $query = Organisation::query()->withCount('facilities')->orderBy('name');
        if ($search = $request->string('q')->toString()) {
            $query->where('name', 'like', "%{$search}%");
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        return view('settings.organisations.index', [
            'organisations' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Organisation::class);

        return view('settings.organisations.form', [
            'organisation' => new Organisation([
                'status' => OrganisationStatus::Prospect,
                'billing_plan' => BillingPlan::PerClinic,
            ]),
        ]);
    }

    public function store(StoreOrganisationRequest $request): RedirectResponse
    {
        $organisation = $this->organisations->create($request->validated());

        return redirect()->route('settings.organisations.show', $organisation)->with('success', __('settings.saved'));
    }

    public function show(Organisation $organisation): View
    {
        $this->authorize('view', $organisation);

        return view('settings.organisations.show', [
            'organisation' => $organisation->load('facilities'),
        ]);
    }

    public function edit(Organisation $organisation): View
    {
        $this->authorize('update', $organisation);

        return view('settings.organisations.form', [
            'organisation' => $organisation,
        ]);
    }

    public function update(UpdateOrganisationRequest $request, Organisation $organisation): RedirectResponse
    {
        $this->organisations->update($organisation, $request->validated());

        return redirect()->route('settings.organisations.show', $organisation)->with('success', __('settings.saved'));
    }

    public function destroy(Organisation $organisation): RedirectResponse
    {
        $this->authorize('delete', $organisation);
        $this->organisations->delete($organisation);

        return redirect()->route('settings.organisations.index')->with('success', __('settings.deleted'));
    }
}

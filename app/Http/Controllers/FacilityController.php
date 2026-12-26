<?php

namespace App\Http\Controllers;

use App\Enums\FacilityStatus;
use App\Http\Requests\StoreFacilityRequest;
use App\Models\Area;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\Organisation;
use App\Models\PartnerOrganization;
use App\Models\ServiceType;
use App\Services\CsvImportService;
use App\Services\FacilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function __construct(private FacilityService $facilities) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Facility::class);

        $query = Facility::query()->with(['type', 'area', 'partner'])->orderBy('name');

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
            });
        }

        foreach (['area_id', 'facility_type_id', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        return view('settings.facilities.index', [
            'facilities' => $query->paginate(20)->withQueryString(),
            'areas' => Area::query()->orderBy('name')->get(),
            'types' => FacilityType::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Facility::class);

        return $this->form(new Facility(['status' => FacilityStatus::Active]));
    }

    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('service_type_ids');
        $data['is_referral_facility'] = $request->boolean('is_referral_facility');
        $data['status'] = $data['status'] ?? FacilityStatus::Active;
        $this->facilities->create($data, $request->input('service_type_ids', []));

        $warning = $this->facilities->areaWarning((int) $request->input('area_id'));

        return redirect()->route('settings.facilities.index')
            ->with('success', __('settings.saved'))
            ->with('warning', $warning);
    }

    public function show(Facility $facility): View
    {
        $this->authorize('view', $facility);

        return view('settings.facilities.show', ['facility' => $facility->load(['type', 'area', 'partner', 'organisation', 'services'])]);
    }

    public function edit(Facility $facility): View
    {
        $this->authorize('update', $facility);

        return $this->form($facility);
    }

    public function update(StoreFacilityRequest $request, Facility $facility): RedirectResponse
    {
        $this->authorize('update', $facility);
        $data = $request->safe()->except('service_type_ids');
        $data['is_referral_facility'] = $request->boolean('is_referral_facility');
        $this->facilities->update($facility, $data, $request->input('service_type_ids', []));

        return redirect()->route('settings.facilities.index')->with('success', __('settings.saved'));
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        $this->authorize('delete', $facility);
        $this->facilities->delete($facility);

        return redirect()->route('settings.facilities.index')->with('success', __('settings.deleted'));
    }

    public function importForm(): View
    {
        $this->authorize('create', Facility::class);

        return view('settings.facilities.import');
    }

    public function import(Request $request, CsvImportService $csv): RedirectResponse|View
    {
        $this->authorize('create', Facility::class);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt']]);
        $result = $csv->dryRunFacilities($request->file('file'));

        if ($result['errors'] !== []) {
            return view('settings.facilities.import', ['errorsList' => $result['errors']]);
        }

        if (! $request->boolean('confirm')) {
            return view('settings.facilities.import', ['preview' => $result['rows']]);
        }

        $csv->importFacilities($result['rows']);

        return redirect()->route('settings.facilities.index')->with('success', __('settings.imported'));
    }

    private function form(Facility $facility): View
    {
        return view('settings.facilities.form', [
            'facility' => $facility->load('services'),
            'types' => FacilityType::query()->active()->orderBy('name')->get(),
            'areas' => Area::query()->where('is_active', true)->orderBy('name')->get(),
            'partners' => PartnerOrganization::query()->orderBy('name')->get(),
            'organisations' => Organisation::query()->orderBy('name')->get(),
            'services' => ServiceType::query()->active()->orderBy('name')->get(),
        ]);
    }
}

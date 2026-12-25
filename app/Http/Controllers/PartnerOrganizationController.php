<?php

namespace App\Http\Controllers;

use App\Enums\PartnerStatus;
use App\Enums\PartnerType;
use App\Models\Area;
use App\Models\PartnerOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerOrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PartnerOrganization::class);

        $query = PartnerOrganization::query()->orderBy('name');
        if ($search = $request->string('q')->toString()) {
            $query->where('name', 'like', "%{$search}%");
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('settings.partners.index', [
            'partners' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', PartnerOrganization::class);

        return view('settings.partners.form', [
            'partner' => new PartnerOrganization(['status' => PartnerStatus::Active]),
            'areas' => Area::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PartnerOrganization::class);
        $data = $this->validated($request);
        $partner = PartnerOrganization::query()->create($data);
        $partner->areas()->sync($request->input('area_ids', []));

        return redirect()->route('settings.partners.index')->with('success', __('settings.saved'));
    }

    public function edit(PartnerOrganization $partnerOrganization): View
    {
        $this->authorize('update', $partnerOrganization);

        return view('settings.partners.form', [
            'partner' => $partnerOrganization->load('areas'),
            'areas' => Area::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, PartnerOrganization $partnerOrganization): RedirectResponse
    {
        $this->authorize('update', $partnerOrganization);
        $partnerOrganization->update($this->validated($request, $partnerOrganization));
        $partnerOrganization->areas()->sync($request->input('area_ids', []));

        return redirect()->route('settings.partners.index')->with('success', __('settings.saved'));
    }

    public function destroy(PartnerOrganization $partnerOrganization): RedirectResponse
    {
        $this->authorize('delete', $partnerOrganization);
        $partnerOrganization->delete();

        return redirect()->route('settings.partners.index')->with('success', __('settings.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?PartnerOrganization $partner = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('partner_organizations', 'name')->ignore($partner?->id)],
            'type' => ['required', Rule::enum(PartnerType::class)],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'size:2'],
            'status' => ['required', Rule::enum(PartnerStatus::class)],
            'notes' => ['nullable', 'string'],
            'area_ids' => ['nullable', 'array'],
            'area_ids.*' => ['exists:areas,id'],
        ]);
    }
}

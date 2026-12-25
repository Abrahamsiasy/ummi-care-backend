<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAreaRequest;
use App\Models\Area;
use App\Services\AreaService;
use App\Services\CsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function __construct(private AreaService $areas) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Area::class);

        $query = Area::query()->with('parent')->orderBy('level')->orderBy('name');

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('level')) {
            $query->where('level', $request->string('level'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $areas = $query->paginate(20)->withQueryString();
        $tree = Area::query()->whereNull('parent_id')->with('children.children.children.children')->orderBy('name')->get();

        return view('settings.areas.index', [
            'areas' => $areas,
            'tree' => $tree,
            'areaService' => $this->areas,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Area::class);

        return view('settings.areas.form', [
            'area' => new Area(['is_active' => true]),
            'parents' => Area::query()->orderBy('name')->get(),
            'levels' => $this->areas->enabledLevels(),
        ]);
    }

    public function store(StoreAreaRequest $request): RedirectResponse
    {
        $this->areas->create($request->validated() + ['is_active' => $request->boolean('is_active', true)]);

        return redirect()->route('settings.areas.index')->with('success', __('settings.saved'));
    }

    public function edit(Area $area): View
    {
        $this->authorize('update', $area);

        return view('settings.areas.form', [
            'area' => $area,
            'parents' => Area::query()->where('id', '!=', $area->id)->orderBy('name')->get(),
            'levels' => $this->areas->enabledLevels(),
        ]);
    }

    public function update(StoreAreaRequest $request, Area $area): RedirectResponse
    {
        $this->authorize('update', $area);
        $this->areas->update($area, $request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('settings.areas.index')->with('success', __('settings.saved'));
    }

    public function destroy(Area $area): RedirectResponse
    {
        $this->authorize('delete', $area);
        $this->areas->delete($area);

        return redirect()->route('settings.areas.index')->with('success', __('settings.deleted'));
    }

    public function deactivate(Area $area): RedirectResponse
    {
        $this->authorize('update', $area);
        $this->areas->deactivate($area);

        return back()->with('success', __('settings.saved'));
    }

    public function importForm(): View
    {
        $this->authorize('create', Area::class);

        return view('settings.areas.import');
    }

    public function import(Request $request, CsvImportService $csv): RedirectResponse|View
    {
        $this->authorize('create', Area::class);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt']]);

        $result = $csv->dryRunAreas($request->file('file'));

        if ($result['errors'] !== []) {
            return view('settings.areas.import', ['errorsList' => $result['errors']]);
        }

        if (! $request->boolean('confirm')) {
            return view('settings.areas.import', ['preview' => $result['rows']]);
        }

        $csv->importAreas($result['rows']);

        return redirect()->route('settings.areas.index')->with('success', __('settings.imported'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Lookup;
use App\Services\LookupService;
use App\Support\LookupRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LookupController extends Controller
{
    public function __construct(private LookupService $lookups) {}

    public function index(): View
    {
        $this->authorize('viewAny', Lookup::class);

        $lists = [];

        foreach (LookupRegistry::all() as $slug => $model) {
            $clinical = $model::isClinical();
            $lists[] = [
                'slug' => $slug,
                'label' => LookupRegistry::label($slug),
                'clinical' => $clinical,
                'total' => $model::query()->count(),
                'drafts' => $clinical ? $model::query()->where('is_draft', true)->count() : 0,
            ];
        }

        return view('settings.lookups.index', ['lists' => $lists]);
    }

    public function show(Request $request, string $list): View
    {
        $this->authorize('viewAny', Lookup::class);
        $model = LookupRegistry::model($list);
        $query = $model::query()->orderBy('sort_order')->orderBy('name');

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
            });
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        if ($request->filled('is_draft')) {
            $query->where('is_draft', $request->boolean('is_draft'));
        }

        return view('settings.lookups.show', [
            'list' => $list,
            'label' => LookupRegistry::label($list),
            'model' => $model,
            'records' => $query->paginate(20)->withQueryString(),
            'clinical' => $model::isClinical(),
            'draftCount' => $model::isClinical() ? $model::query()->where('is_draft', true)->count() : 0,
        ]);
    }

    public function create(string $list): View
    {
        $model = LookupRegistry::model($list);
        $this->authorize('create', $model);

        return view('settings.lookups.form', [
            'list' => $list,
            'record' => new $model(['is_active' => true]),
            'clinical' => $model::isClinical(),
            'extraFields' => LookupRegistry::extraFields($list),
        ]);
    }

    public function store(Request $request, string $list): RedirectResponse
    {
        $model = LookupRegistry::model($list);
        $this->authorize('create', $model);
        $this->lookups->create(new $model, $this->validated($request, $model, true));

        return redirect()->route('settings.lookups.show', $list)->with('success', __('settings.saved'));
    }

    public function edit(string $list, int $id): View
    {
        $model = LookupRegistry::model($list);
        $record = $model::query()->findOrFail($id);
        $this->authorize('update', $record);

        return view('settings.lookups.form', [
            'list' => $list,
            'record' => $record,
            'clinical' => $model::isClinical(),
            'extraFields' => LookupRegistry::extraFields($list),
        ]);
    }

    public function update(Request $request, string $list, int $id): RedirectResponse
    {
        $model = LookupRegistry::model($list);
        $record = $model::query()->findOrFail($id);
        $this->authorize('update', $record);
        $this->lookups->update($record, $this->validated($request, $model, false));

        return redirect()->route('settings.lookups.show', $list)->with('success', __('settings.saved'));
    }

    public function destroy(string $list, int $id): RedirectResponse
    {
        $model = LookupRegistry::model($list);
        $record = $model::query()->findOrFail($id);
        $this->authorize('delete', $record);
        $this->lookups->delete($record);

        return back()->with('success', __('settings.deleted'));
    }

    public function approve(string $list, int $id): RedirectResponse
    {
        $model = LookupRegistry::model($list);
        $record = $model::query()->findOrFail($id);
        $this->authorize('approve', $record);
        $this->lookups->approve($record);

        return back()->with('success', __('settings.approved'));
    }

    public function approveList(string $list): RedirectResponse
    {
        $this->authorize('approve', LookupRegistry::model($list));
        $this->lookups->approveList($list);

        return back()->with('success', __('settings.approved'));
    }

    /**
     * @param  class-string<Lookup>  $model
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $model, bool $creating): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ];

        if ($creating) {
            $rules['code'] = ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', 'unique:'.$model::query()->getModel()->getTable().',code'];
        } elseif ($request->filled('code')) {
            $rules['code'] = ['required', 'string'];
        }

        $list = (string) $request->route('list');
        foreach (LookupRegistry::extraFields($list) as $field => $meta) {
            $rules[$field] = match ($meta['type']) {
                'int' => ['nullable', 'integer'],
                'bool' => ['sometimes', 'boolean'],
                'select' => ['required', 'in:'.implode(',', $meta['options'] ?? [])],
                default => ['nullable', 'string', 'max:150'],
            };
        }

        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        foreach (LookupRegistry::extraFields($list) as $field => $meta) {
            if ($meta['type'] === 'bool') {
                $data[$field] = $request->boolean($field);
            }
        }

        return $data;
    }
}

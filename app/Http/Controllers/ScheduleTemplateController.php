<?php

namespace App\Http\Controllers;

use App\Enums\ScheduleAnchor;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use App\Models\Vaccine;
use App\Services\ScheduleTemplateService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleTemplateController extends Controller
{
    public function __construct(private ScheduleTemplateService $templates) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ScheduleTemplate::class);
        $query = ScheduleTemplate::query()->orderBy('applies_to')->orderByDesc('version');
        if ($request->filled('applies_to')) {
            $query->where('applies_to', $request->string('applies_to'));
        }

        return view('settings.schedules.index', [
            'templates' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', ScheduleTemplate::class);

        return view('settings.schedules.form', ['template' => new ScheduleTemplate]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ScheduleTemplate::class);
        $template = $this->templates->create($request->validate([
            'name' => ['required', 'string', 'max:150'],
            'applies_to' => ['required', Rule::enum(ScheduleAppliesTo::class)],
            'source_reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]));

        return redirect()->route('settings.schedules.show', $template)->with('success', __('settings.saved'));
    }

    public function show(Request $request, ScheduleTemplate $scheduleTemplate): View
    {
        $this->authorize('view', $scheduleTemplate);
        $preview = [];
        if ($request->filled('preview_date')) {
            $preview = $this->templates->preview($scheduleTemplate, Carbon::parse($request->string('preview_date')));
        }

        return view('settings.schedules.show', [
            'template' => $scheduleTemplate->load('items.vaccine'),
            'preview' => $preview,
            'vaccines' => Vaccine::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ScheduleTemplate $scheduleTemplate): RedirectResponse
    {
        $this->authorize('update', $scheduleTemplate);
        $this->templates->update($scheduleTemplate, $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'source_reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]));

        return back()->with('success', __('settings.saved'));
    }

    public function storeItem(Request $request, ScheduleTemplate $scheduleTemplate): RedirectResponse
    {
        $this->authorize('update', $scheduleTemplate);
        $this->templates->saveItem($scheduleTemplate, $this->itemData($request));

        return back()->with('success', __('settings.saved'));
    }

    public function destroyItem(ScheduleTemplate $scheduleTemplate, ScheduleTemplateItem $item): RedirectResponse
    {
        $this->authorize('update', $scheduleTemplate);
        $this->templates->deleteItem($scheduleTemplate, $item);

        return back()->with('success', __('settings.deleted'));
    }

    public function approve(ScheduleTemplate $scheduleTemplate): RedirectResponse
    {
        $this->authorize('approve', $scheduleTemplate);
        $this->templates->approve($scheduleTemplate);

        return back()->with('success', __('settings.approved'));
    }

    public function copy(ScheduleTemplate $scheduleTemplate): RedirectResponse
    {
        $this->authorize('create', ScheduleTemplate::class);
        $copy = $this->templates->copyToNewVersion($scheduleTemplate);

        return redirect()->route('settings.schedules.show', $copy)->with('success', __('settings.saved'));
    }

    /**
     * @return array<string, mixed>
     */
    private function itemData(Request $request): array
    {
        $data = $request->validate([
            'sequence' => ['required', 'integer'],
            'label' => ['required', 'string', 'max:150'],
            'event_type' => ['required', Rule::enum(ScheduleEventType::class)],
            'anchor' => ['required', Rule::enum(ScheduleAnchor::class)],
            'offset_days' => ['required', 'integer'],
            'offset_months' => ['nullable', 'integer'],
            'window_before_days' => ['nullable', 'integer'],
            'window_after_days' => ['nullable', 'integer'],
            'vaccine_id' => ['nullable', 'exists:vaccines,id'],
            'dose_number' => ['nullable', 'integer'],
            'condition' => ['nullable', Rule::enum(ScheduleCondition::class)],
        ]);
        $data['offset_months'] = $data['offset_months'] ?? 0;
        $data['window_before_days'] = $data['window_before_days'] ?? 0;
        $data['window_after_days'] = $data['window_after_days'] ?? 0;
        $data['condition'] = $data['condition'] ?? ScheduleCondition::Always;
        $data['send_reminder'] = $request->boolean('send_reminder', true);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}

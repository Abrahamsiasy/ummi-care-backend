<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleEventType;
use App\Enums\ScheduleGenerationStatus;
use App\Enums\ScheduleItemStatus;
use App\Jobs\ApplyScheduleTemplateJob;
use App\Models\Baby;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\Pregnancy;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\User;
use App\Services\ScheduleGenerator;
use App\Services\ScheduleQueries;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        private ScheduleQueries $queries,
        private ScheduleService $schedules,
        private ScheduleGenerator $generator,
    ) {}

    public function worklist(Request $request): View
    {
        $this->authorize('viewAny', ScheduleItem::class);

        $items = $this->queries->worklist($request->user(), $request->only([
            'facility_id', 'midwife_id', 'status', 'event_type', 'from', 'to', 'high_risk',
        ]))->paginate(30)->withQueryString();

        return view('schedules.worklist', [
            'items' => $items,
            'facilities' => Facility::query()->orderBy('name')->get(),
            'midwives' => User::role(RoleName::Midwife->value)->orderBy('name')->get(),
            'statuses' => [ScheduleItemStatus::Due, ScheduleItemStatus::Missed, ScheduleItemStatus::Upcoming],
            'eventTypes' => ScheduleEventType::cases(),
        ]);
    }

    public function pending(Request $request): View
    {
        $this->authorize('pending', ScheduleItem::class);

        $pregnancies = Pregnancy::query()
            ->with('mother.facility')
            ->where('schedule_status', ScheduleGenerationStatus::Pending)
            ->whereHas('mother', fn ($query) => $query->visibleTo($request->user()))
            ->get()
            ->map(fn (Pregnancy $pregnancy) => [
                'record' => $pregnancy->mother?->displayName(),
                'kind' => $pregnancy->status->value === 'delivered' || $pregnancy->status->value === 'ended_early'
                    ? __('schedule.postnatal')
                    : __('schedule.pregnancy'),
                'why' => $this->generator->pendingReason(
                    $pregnancy->status->value === 'active' ? ScheduleAppliesTo::Pregnancy : ScheduleAppliesTo::PostnatalMother
                ),
                'url' => $pregnancy->mother ? route('mothers.show', [$pregnancy->mother, 'tab' => 'schedule']) : null,
            ]);

        $babies = Baby::query()
            ->with('mother')
            ->where('schedule_status', ScheduleGenerationStatus::Pending)
            ->visibleTo($request->user())
            ->get()
            ->map(fn (Baby $baby) => [
                'record' => $baby->displayName(),
                'kind' => __('schedule.baby'),
                'why' => $this->generator->pendingReason(ScheduleAppliesTo::Baby),
                'url' => route('babies.show', [$baby, 'tab' => 'schedule']),
            ]);

        return view('schedules.pending', [
            'rows' => $pregnancies->concat($babies),
        ]);
    }

    public function storeMotherItem(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('view', $mother);
        $this->authorize('add', ScheduleItem::class);
        abort_unless($mother->isVisibleTo($request->user()), 403);

        $this->schedules->addExtraVisit($mother, $request->validate([
            'event_type' => ['required'],
            'label' => ['required', 'string', 'max:150'],
            'due_date' => ['required', 'date'],
            'window_before_days' => ['nullable', 'integer', 'min:0'],
            'window_after_days' => ['nullable', 'integer', 'min:0'],
        ]), $request->user());

        return back()->with('success', __('schedule.saved'));
    }

    public function storeBabyItem(Request $request, Baby $baby): RedirectResponse
    {
        $this->authorize('view', $baby);
        $this->authorize('add', ScheduleItem::class);

        $this->schedules->addExtraVisit($baby, $request->validate([
            'event_type' => ['required'],
            'label' => ['required', 'string', 'max:150'],
            'due_date' => ['required', 'date'],
            'window_before_days' => ['nullable', 'integer', 'min:0'],
            'window_after_days' => ['nullable', 'integer', 'min:0'],
        ]), $request->user());

        return back()->with('success', __('schedule.saved'));
    }

    public function reschedule(Request $request, ScheduleItem $scheduleItem): RedirectResponse
    {
        $this->authorize('record', $scheduleItem);
        $data = $request->validate([
            'due_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $this->schedules->reschedule($scheduleItem, $data['due_date'], $data['reason'], $request->user());

        return back()->with('success', __('schedule.saved'));
    }

    public function cancel(Request $request, ScheduleItem $scheduleItem): RedirectResponse
    {
        $this->authorize('cancel', $scheduleItem);
        $this->schedules->cancelManual($scheduleItem, $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ])['note'], $request->user());

        return back()->with('success', __('schedule.saved'));
    }

    public function complete(Request $request, ScheduleItem $scheduleItem): RedirectResponse
    {
        $this->authorize('record', $scheduleItem);
        $data = $request->validate([
            'completed_on' => ['required', 'date'],
            'note' => ['required', 'string', 'max:255'],
        ]);
        $this->schedules->completeManual($scheduleItem, $data['completed_on'], $data['note'], $request->user());

        return back()->with('success', __('schedule.saved'));
    }

    public function applyTemplate(Request $request, ScheduleTemplate $scheduleTemplate): RedirectResponse
    {
        $this->authorize('applyTemplate', ScheduleItem::class);
        ApplyScheduleTemplateJob::dispatch($scheduleTemplate->id);

        return back()->with('success', __('schedule.apply_queued'));
    }
}

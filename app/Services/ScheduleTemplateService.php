<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\ScheduleAnchor;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleEventType;
use App\Exceptions\DomainException;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleTemplateService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ScheduleTemplate
    {
        $latest = ScheduleTemplate::query()->where('applies_to', $data['applies_to'])->max('version');
        $data['version'] = ((int) $latest) + 1;
        $data['status'] = ContentStatus::Draft;

        return ScheduleTemplate::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ScheduleTemplate $template, array $data): ScheduleTemplate
    {
        $this->assertEditable($template);
        $template->update($data);

        return $template->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveItem(ScheduleTemplate $template, array $data, ?ScheduleTemplateItem $item = null): ScheduleTemplateItem
    {
        $this->assertEditable($template);
        $this->assertItem($template, $data);

        if ($item) {
            $item->update($data);

            return $item->refresh();
        }

        $data['schedule_template_id'] = $template->id;

        return ScheduleTemplateItem::query()->create($data);
    }

    public function deleteItem(ScheduleTemplate $template, ScheduleTemplateItem $item): void
    {
        $this->assertEditable($template);
        $item->delete();
    }

    public function approve(ScheduleTemplate $template): ScheduleTemplate
    {
        return DB::transaction(function () use ($template): ScheduleTemplate {
            ScheduleTemplate::query()
                ->where('applies_to', $template->applies_to)
                ->where('status', ContentStatus::Approved)
                ->where('id', '!=', $template->id)
                ->update(['status' => ContentStatus::Retired]);

            $template->update([
                'status' => ContentStatus::Approved,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            return $template->refresh();
        });
    }

    public function copyToNewVersion(ScheduleTemplate $template): ScheduleTemplate
    {
        return DB::transaction(function () use ($template): ScheduleTemplate {
            $copy = $this->create([
                'name' => $template->name,
                'applies_to' => $template->applies_to,
                'source_reference' => $template->source_reference,
                'description' => $template->description,
            ]);

            foreach ($template->items as $item) {
                $data = $item->only([
                    'sequence', 'label', 'label_translations', 'event_type', 'anchor',
                    'offset_days', 'offset_months', 'window_before_days', 'window_after_days',
                    'vaccine_id', 'dose_number', 'condition', 'send_reminder', 'is_active',
                ]);
                $data['schedule_template_id'] = $copy->id;
                ScheduleTemplateItem::query()->create($data);
            }

            return $copy->load('items');
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function preview(ScheduleTemplate $template, Carbon $anchorDate): array
    {
        $rows = [];

        foreach ($template->items()->where('is_active', true)->get() as $item) {
            $base = $this->baseDate($template, $item->anchor, $anchorDate);
            $due = $base->copy()->addMonthsNoOverflow((int) $item->offset_months)->addDays((int) $item->offset_days);

            $rows[] = [
                'label' => $item->label,
                'event_type' => $item->event_type->value,
                'due_date' => $due->toDateString(),
                'window_start' => $due->copy()->subDays((int) $item->window_before_days)->toDateString(),
                'window_end' => $due->copy()->addDays((int) $item->window_after_days)->toDateString(),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assertItem(ScheduleTemplate $template, array $data): void
    {
        $event = $data['event_type'] instanceof ScheduleEventType ? $data['event_type'] : ScheduleEventType::from($data['event_type']);
        $anchor = $data['anchor'] instanceof ScheduleAnchor ? $data['anchor'] : ScheduleAnchor::from($data['anchor']);

        if ($event === ScheduleEventType::VaccineDose && (empty($data['vaccine_id']) || empty($data['dose_number']))) {
            throw ValidationException::withMessages([
                'vaccine_id' => __('settings.vaccine_dose_required'),
            ]);
        }

        $allowed = match ($template->applies_to) {
            ScheduleAppliesTo::Pregnancy => [ScheduleAnchor::Lmp, ScheduleAnchor::Edd],
            ScheduleAppliesTo::PostnatalMother => [ScheduleAnchor::DeliveryDate],
            ScheduleAppliesTo::Baby => [ScheduleAnchor::BirthDate],
        };

        if (! in_array($anchor, $allowed, true)) {
            throw ValidationException::withMessages([
                'anchor' => __('settings.anchor_mismatch'),
            ]);
        }
    }

    private function assertEditable(ScheduleTemplate $template): void
    {
        if (! $template->isEditable()) {
            throw new DomainException(__('settings.approved_locked'));
        }
    }

    private function baseDate(ScheduleTemplate $template, ScheduleAnchor $anchor, Carbon $input): Carbon
    {
        if ($template->applies_to === ScheduleAppliesTo::Pregnancy && $anchor === ScheduleAnchor::Edd) {
            return $input->copy()->addDays((int) Settings::get('pregnancy.edd_days_from_lmp', 280));
        }

        return $input->copy();
    }
}

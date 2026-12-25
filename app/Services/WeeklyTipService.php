<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Exceptions\DomainException;
use App\Models\WeeklyTip;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WeeklyTipService
{
    public function __construct(private MessageTemplateService $messages) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?WeeklyTip $tip = null): WeeklyTip
    {
        $this->messages->assertBody($data['body']);

        if ($tip) {
            if ($tip->status !== ContentStatus::Draft) {
                throw new DomainException(__('settings.approved_locked'));
            }
            $tip->update($data);

            return $tip->refresh();
        }

        $data['status'] = ContentStatus::Draft;

        return WeeklyTip::query()->create($data);
    }

    public function approve(WeeklyTip $tip, bool $privacyConfirmed): WeeklyTip
    {
        if (! $privacyConfirmed) {
            throw ValidationException::withMessages([
                'privacy_confirmed' => __('settings.privacy_checkbox_required'),
            ]);
        }

        $this->messages->assertBody($tip->body);

        return DB::transaction(function () use ($tip): WeeklyTip {
            WeeklyTip::query()
                ->where('audience', $tip->audience)
                ->where('week_number', $tip->week_number)
                ->where('language_code', $tip->language_code)
                ->where('status', ContentStatus::Approved)
                ->where('id', '!=', $tip->id)
                ->update(['status' => ContentStatus::Retired]);

            $tip->update([
                'status' => ContentStatus::Approved,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            return $tip->refresh();
        });
    }
}

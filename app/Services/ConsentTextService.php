<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Exceptions\DomainException;
use App\Models\ConsentText;
use Illuminate\Support\Facades\DB;

class ConsentTextService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ConsentText
    {
        $latest = ConsentText::query()
            ->where('consent_type', $data['consent_type'])
            ->where('language_code', $data['language_code'])
            ->max('version');

        $data['version'] = ((int) $latest) + 1;
        $data['status'] = ContentStatus::Draft;

        return ConsentText::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ConsentText $text, array $data): ConsentText
    {
        if ($text->status !== ContentStatus::Draft) {
            throw new DomainException(__('settings.approved_locked'));
        }

        $text->update($data);

        return $text->refresh();
    }

    public function approve(ConsentText $text): ConsentText
    {
        return DB::transaction(function () use ($text): ConsentText {
            ConsentText::query()
                ->where('consent_type', $text->consent_type)
                ->where('language_code', $text->language_code)
                ->where('status', ContentStatus::Approved)
                ->where('id', '!=', $text->id)
                ->update(['status' => ContentStatus::Retired]);

            $text->update([
                'status' => ContentStatus::Approved,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            return $text->refresh();
        });
    }
}

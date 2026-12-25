<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\MessageTemplateKey;
use App\Exceptions\DomainException;
use App\Models\ConditionType;
use App\Models\LabTestType;
use App\Models\Language;
use App\Models\MessageTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessageTemplateService
{
    public const PLACEHOLDERS = [
        'first_name', 'visit_label', 'visit_date', 'facility_name',
        'midwife_name', 'midwife_phone', 'baby_name', 'project_phone',
    ];

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): MessageTemplate
    {
        $this->assertBody($data['body']);
        $latest = MessageTemplate::query()
            ->where('key', $data['key'])
            ->where('language_code', $data['language_code'])
            ->max('version');
        $data['version'] = ((int) $latest) + 1;
        $data['status'] = ContentStatus::Draft;

        return MessageTemplate::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MessageTemplate $template, array $data): MessageTemplate
    {
        if ($template->status !== ContentStatus::Draft) {
            throw new DomainException(__('settings.approved_locked'));
        }

        $this->assertBody($data['body'] ?? $template->body);
        $template->update($data);

        return $template->refresh();
    }

    public function approve(MessageTemplate $template, bool $privacyConfirmed): MessageTemplate
    {
        if (! $privacyConfirmed) {
            throw ValidationException::withMessages([
                'privacy_confirmed' => __('settings.privacy_checkbox_required'),
            ]);
        }

        $this->assertBody($template->body);

        return DB::transaction(function () use ($template): MessageTemplate {
            MessageTemplate::query()
                ->where('key', $template->key)
                ->where('language_code', $template->language_code)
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

    public function assertBody(string $body): void
    {
        preg_match_all('/\{([^}]+)\}/', $body, $matches);

        foreach ($matches[1] as $placeholder) {
            if (! in_array($placeholder, self::PLACEHOLDERS, true)) {
                throw ValidationException::withMessages([
                    'body' => __('settings.unknown_placeholder', ['name' => $placeholder]),
                ]);
            }
        }

        $names = ConditionType::query()->pluck('name')
            ->merge(LabTestType::query()->pluck('name'))
            ->filter();

        foreach ($names as $name) {
            if ($name !== '' && preg_match('/\b'.preg_quote($name, '/').'\b/i', $body)) {
                throw ValidationException::withMessages([
                    'body' => __('settings.message_contains_clinical_name', ['name' => $name]),
                ]);
            }
        }
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function translationGrid(): array
    {
        $languages = Language::query()->where('is_active', true)->orderBy('code')->pluck('code');
        $grid = [];

        foreach (MessageTemplateKey::cases() as $key) {
            foreach ($languages as $code) {
                $approved = MessageTemplate::query()->where('key', $key)->where('language_code', $code)->where('status', ContentStatus::Approved)->exists();
                $draft = MessageTemplate::query()->where('key', $key)->where('language_code', $code)->where('status', ContentStatus::Draft)->exists();
                $grid[$key->value][$code] = $approved ? 'approved' : ($draft ? 'draft' : 'missing');
            }
        }

        return $grid;
    }
}

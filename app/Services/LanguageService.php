<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\MessageTemplateKey;
use App\Exceptions\DomainException;
use App\Models\Language;
use App\Models\MessageTemplate;

class LanguageService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Language
    {
        $this->assertSmsReady($data);

        return Language::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Language $language, array $data): Language
    {
        $this->assertSmsReady($data, $language);
        $language->update($data);

        return $language->refresh();
    }

    /**
     * @return list<string>
     */
    public function missingApprovedTemplates(string $languageCode): array
    {
        $missing = [];

        foreach (MessageTemplateKey::cases() as $key) {
            $approved = MessageTemplate::query()
                ->where('key', $key)
                ->where('language_code', $languageCode)
                ->where('status', ContentStatus::Approved)
                ->exists();

            if (! $approved) {
                $missing[] = $key->value;
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertSmsReady(array $data, ?Language $language = null): void
    {
        $smsEnabled = (bool) ($data['sms_enabled'] ?? $language?->sms_enabled);
        $code = $data['code'] ?? $language?->code;

        if (! $smsEnabled || ! $code) {
            return;
        }

        $missing = $this->missingApprovedTemplates($code);

        if ($missing !== []) {
            throw new DomainException(__('settings.language_sms_missing', ['keys' => implode(', ', $missing)]));
        }
    }
}

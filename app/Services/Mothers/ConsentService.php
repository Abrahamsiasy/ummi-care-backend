<?php

namespace App\Services\Mothers;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Enums\ContentStatus;
use App\Enums\MotherStatus;
use App\Exceptions\DomainException;
use App\Models\Consent;
use App\Models\ConsentText;
use App\Models\Mother;
use App\Models\User;

class ConsentService
{
    public function __construct(private LaterModuleHooks $later) {}

    public function currentText(ConsentType $type, string $language): ConsentText
    {
        $approved = ConsentText::query()
            ->where('consent_type', $type)
            ->where('language_code', $language)
            ->where('status', ContentStatus::Approved)
            ->orderByDesc('version')
            ->first();

        if ($approved) {
            return $approved;
        }

        // TODO TC-37: production requires approved consent texts.
        if (! app()->environment('production')) {
            $draft = ConsentText::query()
                ->where('consent_type', $type)
                ->where('language_code', $language)
                ->where('status', ContentStatus::Draft)
                ->orderByDesc('version')
                ->first();

            if ($draft) {
                return $draft;
            }
        }

        throw new DomainException(__('mothers.consent_text_missing'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Mother $mother, array $data, User $by): Consent
    {
        $type = $data['consent_type'] instanceof ConsentType
            ? $data['consent_type']
            : ConsentType::from($data['consent_type']);
        $methodValue = $data['method'] instanceof ConsentMethod ? $data['method']->value : (string) $data['method'];
        if ($methodValue === 'signed') {
            $methodValue = ConsentMethod::SignedPaper->value;
        }
        $method = $data['method'] instanceof ConsentMethod && $methodValue !== ConsentMethod::SignedPaper->value
            ? $data['method']
            : ConsentMethod::from($methodValue);

        $this->assertMinorRules($mother, $data, $method);

        if ($method === ConsentMethod::VerbalWitnessed && empty($data['witnessed_by'])) {
            throw new DomainException(__('mothers.witness_required'));
        }

        $language = $data['language_code'] ?? $mother->preferred_language_code;
        $text = $this->currentText($type, $language);

        $consent = Consent::query()->create([
            'uuid' => $data['uuid'] ?? null,
            'mother_id' => $mother->id,
            'consent_type' => $type,
            'consent_text_id' => $text->id,
            'granted' => filter_var($data['granted'], FILTER_VALIDATE_BOOLEAN),
            'method' => $method,
            'given_by_name' => $data['given_by_name'] ?? null,
            'given_by_relationship' => $data['given_by_relationship'] ?? null,
            'witnessed_by' => $data['witnessed_by'] ?? null,
            'recorded_by' => $by->id,
            'recorded_at' => now(),
            'paper_form_path' => $data['paper_form_path'] ?? null,
        ]);

        if ($type === ConsentType::DataStorage && $consent->granted && $mother->status === MotherStatus::Inactive) {
            $mother->update([
                'status' => MotherStatus::Active,
                'status_changed_at' => now(),
            ]);
        }

        return $consent;
    }

    public function withdraw(Mother $mother, ConsentType $type, string $reason, User $by, ConsentMethod $method = ConsentMethod::VerbalWitnessed): Consent
    {
        $current = $mother->currentConsent($type);
        $textId = $current?->consent_text_id ?? $this->currentText($type, $mother->preferred_language_code)->id;

        $consent = Consent::query()->create([
            'uuid' => null,
            'mother_id' => $mother->id,
            'consent_type' => $type,
            'consent_text_id' => $textId,
            'granted' => false,
            'method' => $method,
            'recorded_by' => $by->id,
            'recorded_at' => now(),
            'withdrawn_at' => now(),
            'withdrawn_reason' => $reason,
        ]);

        if ($type === ConsentType::DataStorage) {
            $mother->update([
                'status' => MotherStatus::Inactive,
                'status_changed_at' => now(),
            ]);
            $this->later->cancelOpenScheduleItems($mother, 'consent_withdrawn');
            $this->later->cancelQueuedSms($mother);
        }

        if ($type === ConsentType::Sms) {
            $this->later->cancelQueuedSms($mother);
        }

        return $consent;
    }

    public function hasSmsConsent(Mother $mother): bool
    {
        $consent = $mother->currentConsent(ConsentType::Sms);

        return $consent !== null && $consent->granted && $consent->withdrawn_at === null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assertMinorRules(Mother $mother, array $data, ConsentMethod $method): void
    {
        $age = $mother->ageYears();
        if ($age === null || $age >= 18) {
            return;
        }

        $hasGuardian = filled($data['given_by_name'] ?? null) || filled($data['given_by_relationship'] ?? null);
        if ($hasGuardian && (blank($data['given_by_name'] ?? null) || blank($data['given_by_relationship'] ?? null))) {
            throw new DomainException(__('mothers.guardian_required'));
        }

        if ($hasGuardian && ! in_array($method, [ConsentMethod::SignedPaper, ConsentMethod::VerbalWitnessed], true)) {
            throw new DomainException(__('mothers.minor_method_required'));
        }
    }

    public function isMinorWithoutGuardian(Mother $mother, array $consents): bool
    {
        $age = $mother->ageYears();
        if ($age === null || $age >= 18) {
            return false;
        }

        foreach ($consents as $row) {
            if (filled($row['given_by_name'] ?? null) && filled($row['given_by_relationship'] ?? null)) {
                return false;
            }
        }

        return true;
    }
}

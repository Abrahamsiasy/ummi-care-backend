<?php

namespace App\Services;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use App\Enums\RoleName;
use App\Models\Mother;
use App\Models\SmsInboundMessage;
use App\Models\User;
use App\Services\Mothers\ConsentService;
use App\Sms\InboundSms;
use App\Support\BlindIndex;
use App\Support\Phone;

class SmsInboundService
{
    public function __construct(
        private ConsentService $consents,
        private SmsService $sms,
    ) {}

    public function handle(InboundSms $inbound): SmsInboundMessage
    {
        $phone = Phone::normalise($inbound->fromE164) ?? $inbound->fromE164;
        $hash = BlindIndex::hash($phone);
        $mother = $hash ? Mother::query()->where('phone_hash', $hash)->first() : null;
        $isStop = $this->isStop($inbound->text);

        $row = SmsInboundMessage::query()->create([
            'mother_id' => $mother?->id,
            'phone' => $phone,
            'phone_hash' => $hash,
            'body' => $inbound->text,
            'is_stop' => $isStop,
            'received_at' => now(),
        ]);

        if ($isStop && $mother) {
            $this->applyStop($mother);
        }

        return $row;
    }

    public function isStop(string $text): bool
    {
        // TODO: match configured STOP words in other languages when those translations exist.
        return strtoupper(trim($text)) === 'STOP';
    }

    private function applyStop(Mother $mother): void
    {
        $by = $this->recorderFor($mother);
        if ($mother->hasSmsConsent() && $by) {
            $this->consents->withdraw($mother, ConsentType::Sms, 'STOP', $by, ConsentMethod::AppCheckbox);
        } else {
            $this->sms->cancelQueuedForMother($mother);
        }

        $this->sms->queueOptOutConfirmation($mother->fresh());
    }

    private function recorderFor(Mother $mother): ?User
    {
        if ($mother->primary_midwife_id) {
            $midwife = User::query()->find($mother->primary_midwife_id);
            if ($midwife) {
                return $midwife;
            }
        }

        if ($mother->created_by) {
            $creator = User::query()->find($mother->created_by);
            if ($creator) {
                return $creator;
            }
        }

        return User::query()->role(RoleName::SuperAdmin->value)->orderBy('id')->first();
    }
}

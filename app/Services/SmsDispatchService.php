<?php

namespace App\Services;

use App\Contracts\SmsGateway;
use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Models\SmsDeliveryReceipt;
use App\Models\SmsMessage;
use App\Sms\SmsReceipt;
use App\Support\SmsPhone;
use Illuminate\Support\Carbon;

class SmsDispatchService
{
    /** @var list<int> */
    public const RETRY_DELAYS = [10, 30, 120];

    public function __construct(
        private SmsGateway $gateway,
        private SmsService $sms,
    ) {}

    public function dispatchDue(): int
    {
        $sent = 0;
        SmsMessage::query()
            ->where('status', SmsStatus::Queued)
            ->where('scheduled_for', '<=', now())
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->each(function (SmsMessage $message) use (&$sent): void {
                if ($this->send($message)) {
                    $sent++;
                }
            });

        return $sent;
    }

    public function send(SmsMessage $message): bool
    {
        $message->loadMissing(['mother.facility', 'mother.primaryMidwife', 'baby', 'scheduleItem', 'template', 'weeklyTip']);

        if (! $this->sms->isInsideSendWindow()) {
            $message->update(['scheduled_for' => $this->sms->intoSendWindow(now())]);

            return false;
        }

        $bypassConsent = $message->message_type === SmsType::OptOutConfirmation;
        $bypassDailyLimit = $bypassConsent || ! $message->message_type->countsTowardDailyLimit();
        $reason = $this->sms->firstFailure($message, $bypassConsent, $bypassDailyLimit, true);
        if ($reason !== null) {
            $message->update([
                'status' => SmsStatus::Skipped,
                'skip_reason' => $reason,
            ]);

            return false;
        }

        $message = $this->sms->refreshBody($message);
        $result = $this->gateway->send($message->phone, $message->body, $message->uuid);
        $attempts = ((int) $message->attempts) + 1;

        if ($result->accepted) {
            $message->update([
                'status' => SmsStatus::Sent,
                'provider_message_id' => $result->providerMessageId,
                'parts_count' => $result->parts ?? $message->parts_count,
                'cost' => $result->cost,
                'currency' => $result->currency,
                'attempts' => $attempts,
                'sent_at' => now(),
                'last_error' => null,
            ]);

            return true;
        }

        $error = $this->safeError($result->errorCode);
        if ($attempts > 3) {
            $message->update([
                'status' => SmsStatus::Failed,
                'attempts' => $attempts,
                'last_error' => $error,
            ]);

            return false;
        }

        $delay = self::RETRY_DELAYS[$attempts - 1] ?? 120;
        $message->update([
            'attempts' => $attempts,
            'last_error' => $error,
            'scheduled_for' => $this->sms->intoSendWindow(Carbon::now()->addMinutes($delay)),
        ]);

        return false;
    }

    public function applyReceipt(SmsReceipt $receipt): void
    {
        $message = null;
        if ($receipt->providerMessageId) {
            $message = SmsMessage::query()->where('provider_message_id', $receipt->providerMessageId)->first();
        }
        if (! $message && $receipt->reference) {
            $message = SmsMessage::query()->where('uuid', $receipt->reference)->first();
        }
        if (! $message) {
            return;
        }

        SmsDeliveryReceipt::query()->create([
            'sms_message_id' => $message->id,
            'provider_status' => $receipt->providerStatus,
            'raw_payload' => SmsPhone::stripFromPayload($receipt->rawPayload),
            'received_at' => now(),
        ]);

        if ($receipt->delivered) {
            $message->update([
                'status' => SmsStatus::Delivered,
                'delivered_at' => now(),
            ]);
        } elseif ($receipt->failed) {
            $message->update([
                'status' => SmsStatus::Failed,
                'last_error' => $this->safeError($receipt->providerStatus),
            ]);
        }
    }

    private function safeError(?string $error): ?string
    {
        if ($error === null || $error === '') {
            return null;
        }

        $clean = preg_replace('/\+?\d{8,15}/', '[removed]', $error) ?? $error;

        return substr($clean, 0, 255);
    }
}

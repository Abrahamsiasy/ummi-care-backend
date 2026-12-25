<?php

namespace App\Sms\Gateways;

use App\Contracts\SmsGateway;
use App\Sms\InboundSms;
use App\Sms\SmsReceipt;
use App\Sms\SmsSendResult;
use App\Support\Phone;
use App\Support\SmsParts;
use App\Support\SmsPhone;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FakeSmsGateway implements SmsGateway
{
    /** @var list<array{to: string, text: string, reference: string, provider_message_id: string}> */
    public array $sent = [];

    public int $failTimes = 0;

    public function send(string $toE164, string $text, string $reference): SmsSendResult
    {
        if ($this->failTimes > 0) {
            $this->failTimes--;

            return SmsSendResult::failed('fake_failure');
        }

        $id = 'fake-'.Str::uuid();
        $this->sent[] = [
            'to' => $toE164,
            'text' => $text,
            'reference' => $reference,
            'provider_message_id' => $id,
        ];

        return SmsSendResult::accepted($id, SmsParts::count($text), '0.0100', 'USD');
    }

    public function failNext(int $times = 1): void
    {
        $this->failTimes = $times;
    }

    public function parseDeliveryReceipt(Request $request): ?SmsReceipt
    {
        $status = strtolower((string) $request->input('status', ''));
        if ($status === '') {
            return null;
        }

        $payload = SmsPhone::stripFromPayload($request->except(['phone', 'from', 'to', 'msisdn']));

        return new SmsReceipt(
            providerStatus: $status,
            rawPayload: is_array($payload) ? $payload : [],
            providerMessageId: $request->input('provider_message_id'),
            reference: $request->input('reference'),
            delivered: in_array($status, ['delivered', 'delivrd'], true),
            failed: in_array($status, ['failed', 'undelivered', 'rejected'], true),
        );
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = (string) config('sms.drivers.fake.secret');
        if ($secret === '') {
            return false;
        }

        $given = (string) ($request->header('X-Sms-Secret') ?: $request->input('secret', ''));

        return hash_equals($secret, $given);
    }

    public function parseInbound(Request $request): ?InboundSms
    {
        $from = Phone::normalise((string) $request->input('from', $request->input('phone', '')));
        $text = trim((string) $request->input('text', $request->input('body', '')));
        if ($from === null || $text === '') {
            return null;
        }

        return new InboundSms($from, $text);
    }

    public function supportsInbound(): bool
    {
        return true;
    }

    public function supportsDeliveryReceipts(): bool
    {
        return true;
    }
}

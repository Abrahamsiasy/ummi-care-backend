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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogSmsGateway implements SmsGateway
{
    public function send(string $toE164, string $text, string $reference): SmsSendResult
    {
        $id = 'log-'.Str::uuid();

        Log::channel('sms')->info('SMS sent', [
            'to' => SmsPhone::mask($toE164),
            'reference' => $reference,
            'parts' => SmsParts::count($text),
            'provider_message_id' => $id,
        ]);

        return SmsSendResult::accepted($id, SmsParts::count($text));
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
        $secret = (string) config('sms.drivers.log.secret');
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

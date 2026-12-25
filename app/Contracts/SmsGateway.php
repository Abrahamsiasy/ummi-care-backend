<?php

namespace App\Contracts;

use App\Sms\InboundSms;
use App\Sms\SmsReceipt;
use App\Sms\SmsSendResult;
use Illuminate\Http\Request;

interface SmsGateway
{
    public function send(string $toE164, string $text, string $reference): SmsSendResult;

    public function parseDeliveryReceipt(Request $request): ?SmsReceipt;

    public function verifyWebhook(Request $request): bool;

    public function parseInbound(Request $request): ?InboundSms;

    public function supportsInbound(): bool;

    public function supportsDeliveryReceipts(): bool;
}

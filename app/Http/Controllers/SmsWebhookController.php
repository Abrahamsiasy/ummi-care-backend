<?php

namespace App\Http\Controllers;

use App\Contracts\SmsGateway;
use App\Jobs\ProcessSmsDeliveryReceipt;
use App\Jobs\ProcessSmsInboundMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class SmsWebhookController extends Controller
{
    public function receipt(Request $request, string $driver): Response
    {
        $gateway = $this->gatewayFor($driver);
        if (! $gateway->verifyWebhook($request)) {
            Log::channel('sms')->warning('SMS webhook rejected', ['driver' => $driver]);

            return response('Unauthorized', 401);
        }

        if ($gateway->supportsDeliveryReceipts()) {
            $receipt = $gateway->parseDeliveryReceipt($request);
            if ($receipt) {
                ProcessSmsDeliveryReceipt::dispatch($receipt);
            }
        }

        return response('OK', 200);
    }

    public function inbound(Request $request, string $driver): Response
    {
        $gateway = $this->gatewayFor($driver);
        if (! $gateway->verifyWebhook($request)) {
            Log::channel('sms')->warning('SMS inbound webhook rejected', ['driver' => $driver]);

            return response('Unauthorized', 401);
        }

        if ($gateway->supportsInbound()) {
            $inbound = $gateway->parseInbound($request);
            if ($inbound) {
                ProcessSmsInboundMessage::dispatch($inbound);
            }
        }

        return response('OK', 200);
    }

    private function gatewayFor(string $driver): SmsGateway
    {
        $class = config('sms.drivers.'.$driver.'.class');
        if (! is_string($class) || ! class_exists($class)) {
            abort(404);
        }

        if ($driver === config('sms.driver')) {
            return app(SmsGateway::class);
        }

        return app($class);
    }
}

<?php

namespace Tests\Feature\Sms;

use App\Contracts\SmsGateway;
use App\Enums\ContentStatus;
use App\Models\MessageTemplate;
use App\Models\WeeklyTip;
use App\Services\Settings;
use App\Sms\Gateways\FakeSmsGateway;
use App\Support\Today;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\Feature\Visits\VisitTestCase;

abstract class SmsTestCase extends VisitTestCase
{
    protected function tearDown(): void
    {
        Today::unfreeze();
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    protected function enableSms(): void
    {
        Settings::set('sms.enabled', true);
    }

    protected function approveSmsContent(): void
    {
        MessageTemplate::query()->update(['status' => ContentStatus::Approved]);
        WeeklyTip::query()->update(['status' => ContentStatus::Approved]);
    }

    protected function fakeGateway(): FakeSmsGateway
    {
        $gateway = app(SmsGateway::class);
        $this->assertInstanceOf(FakeSmsGateway::class, $gateway);

        return $gateway;
    }

    protected function freezeDisplay(string $dateTime): void
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        $now = Carbon::parse($dateTime, $timezone);
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow(CarbonImmutable::parse($dateTime, $timezone));
        Today::freeze($now->toDateString());
    }

    protected function insideWindow(): void
    {
        $this->freezeDisplay(Today::date()->toDateString().' 10:00:00');
    }
}

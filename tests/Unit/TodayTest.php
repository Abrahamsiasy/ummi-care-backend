<?php

namespace Tests\Unit;

use App\Support\Today;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TodayTest extends TestCase
{
    protected function tearDown(): void
    {
        Today::unfreeze();
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_today_uses_africa_juba_when_utc_is_2330(): void
    {
        Carbon::setTestNow(CarbonImmutable::parse('2027-03-10 23:30:00', 'UTC'));

        $this->assertSame('2027-03-11', Today::date()->toDateString());
    }

    public function test_today_can_be_frozen(): void
    {
        Today::freeze('2027-01-15');

        $this->assertSame('2027-01-15', Today::date()->toDateString());
    }
}

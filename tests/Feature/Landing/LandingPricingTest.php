<?php

namespace Tests\Feature\Landing;

use App\Services\Settings;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_asks_visitors_to_contact_us_when_prices_are_empty(): void
    {
        $this->seed(SystemSettingSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee(__('landing.plans_contact'))
            ->assertSee(__('landing.who_pays_pitch'))
            ->assertDontSee('USD 15.00');
    }

    public function test_landing_page_shows_prices_when_they_are_set(): void
    {
        $this->seed(SystemSettingSeeder::class);
        Settings::set('pricing.currency', 'USD');
        Settings::set('pricing.per_clinic_month', '15.00');
        Settings::set('pricing.per_mother_month', '3.00');
        Settings::set('pricing.setup_fee', '40.00');

        $this->get('/')
            ->assertOk()
            ->assertSee('USD 15.00')
            ->assertSee('USD 3.00')
            ->assertSee('USD 40.00')
            ->assertSee(__('landing.plans_contact'));
    }
}

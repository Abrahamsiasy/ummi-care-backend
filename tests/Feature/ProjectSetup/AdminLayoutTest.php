<?php

namespace Tests\Feature\ProjectSetup;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_login_page_uses_the_guest_layout(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('login-page', false)
            ->assertSee('login-card', false)
            ->assertSee(__('landing.staff_login'))
            ->assertSee(route('landing'), false)
            ->assertDontSee('app-sidebar', false)
            ->assertDontSee('app-header', false)
            ->assertDontSee('login-box', false);
    }

    public function test_dashboard_home_renders_inside_the_adminlte_layout_after_login(): void
    {
        $user = User::factory()->superAdmin()->create([
            'name' => 'Ada Admin',
            'email' => 'ada@example.com',
        ]);

        $this->post(route('login'), [
            'email' => 'ada@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('app-wrapper', false)
            ->assertSee('app-sidebar', false)
            ->assertSee('app-header', false)
            ->assertSee('app-main', false)
            ->assertSee('Ada Admin')
            ->assertSee(__('layout.dashboard'))
            ->assertSee(config('app.name'));
    }

    public function test_sidebar_link_wrapped_in_can_is_hidden_without_permission(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-sidebar-link="settings"', false)
            ->assertSee(__('layout.settings'));

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-sidebar-link="settings"', false)
            ->assertDontSee(__('layout.settings'));
    }

    public function test_npm_run_build_succeeds_and_pages_load_adminlte_from_vite(): void
    {
        $result = Process::path(base_path())->timeout(120)->run('npm run build');

        $this->assertTrue($result->successful(), $result->errorOutput() ?: $result->output());
        $this->assertFileExists(public_path('build/manifest.json'));

        $login = $this->get(route('login'))->assertOk();
        $login->assertSee('/build/', false);
        $login->assertDontSee('cdn.jsdelivr.net', false);
        $login->assertDontSee('cdnjs.cloudflare.com', false);
        $login->assertDontSee('unpkg.com', false);

        $admin = User::factory()->superAdmin()->create();

        $dashboard = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $dashboard->assertSee('/build/', false);
        $dashboard->assertDontSee('cdn.jsdelivr.net', false);
        $dashboard->assertDontSee('cdnjs.cloudflare.com', false);
        $dashboard->assertDontSee('unpkg.com', false);
    }
}

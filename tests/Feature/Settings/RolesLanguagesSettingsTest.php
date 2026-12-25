<?php

namespace Tests\Feature\Settings;

use App\Enums\AuditAction;
use App\Enums\ConsentType;
use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\ConsentText;
use App\Models\Language;
use App\Services\BrandingService;
use App\Services\RolePermissionService;
use App\Services\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesLanguagesSettingsTest extends SettingsTestCase
{
    public function test_permission_seeder_creates_every_permission_and_role_with_the_default_matrix(): void
    {
        foreach (RolePermissionService::permissions() as $permission) {
            $this->assertTrue(Permission::query()->where('name', $permission)->exists(), $permission);
        }

        foreach (RoleName::cases() as $roleName) {
            $role = Role::findByName($roleName->value, 'web');
            $expected = collect(RolePermissionService::matrix()[$roleName->value])->sort()->values()->all();
            $actual = $role->permissions()->pluck('name')->sort()->values()->all();
            $this->assertSame($expected, $actual, $roleName->value);
        }
    }

    public function test_admin_can_change_supervisor_permissions_and_audit_row_is_written(): void
    {
        $admin = $this->admin();
        $role = Role::findByName(RoleName::Supervisor->value, 'web');
        $permissions = $role->permissions()->pluck('name')->reject(fn ($name) => $name === 'users.view')->values()->all();

        $this->actingAs($admin)->put(route('settings.roles.update', $role), [
            'permissions' => $permissions,
        ])->assertRedirect();

        $this->assertFalse($role->fresh()->hasPermissionTo('users.view'));
        $this->assertTrue(AuditLog::query()->where('action', AuditAction::PermissionChanged)->exists());
    }

    public function test_nobody_can_change_super_admin_or_mother_permissions(): void
    {
        $admin = $this->admin();

        foreach ([RoleName::SuperAdmin, RoleName::Mother] as $roleName) {
            $role = Role::findByName($roleName->value, 'web');
            $this->actingAs($admin)->put(route('settings.roles.update', $role), [
                'permissions' => ['settings.manage'],
            ])->assertRedirect();
        }

        $this->assertTrue(Role::findByName('super_admin', 'web')->hasPermissionTo('settings.manage'));
        $this->assertFalse(Role::findByName('mother', 'web')->hasPermissionTo('settings.manage'));
    }

    public function test_user_without_settings_manage_gets_403_on_settings_screens(): void
    {
        $midwife = $this->userWithRole(RoleName::Midwife);

        foreach ([
            'settings.areas.index',
            'settings.facilities.index',
            'settings.partners.index',
            'settings.roles.index',
            'settings.languages.index',
            'settings.consent.index',
            'settings.system.index',
            'settings.lookups.index',
            'settings.schedules.index',
            'settings.messages.index',
            'settings.tips.index',
        ] as $route) {
            $this->actingAs($midwife)->get(route($route))->assertForbidden();
        }
    }

    public function test_language_cannot_be_sms_enabled_until_every_template_key_is_approved(): void
    {
        $admin = $this->admin();
        $language = Language::query()->where('code', 'pga')->firstOrFail();

        $this->actingAs($admin)->put(route('settings.languages.update', $language), [
            'code' => 'pga',
            'name' => 'Juba Arabic',
            'sms_encoding' => 'gsm7',
            'sms_enabled' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertFalse($language->fresh()->sms_enabled);
    }

    public function test_approving_consent_v2_retires_v1_and_approved_text_cannot_be_edited(): void
    {
        $admin = $this->admin();
        $lead = $this->userWithRole(RoleName::ClinicalLead);
        $v1 = ConsentText::query()->where('consent_type', ConsentType::DataStorage)->where('version', 1)->firstOrFail();

        $this->actingAs($lead)->post(route('settings.consent.approve', $v1))->assertRedirect();
        $this->assertSame(ContentStatus::Approved, $v1->fresh()->status);

        $this->actingAs($admin)->post(route('settings.consent.store'), [
            'consent_type' => ConsentType::DataStorage->value,
            'language_code' => 'en',
            'body' => 'Draft version two consent text.',
        ])->assertRedirect();

        $v2 = ConsentText::query()->where('consent_type', ConsentType::DataStorage)->where('version', 2)->firstOrFail();
        $this->actingAs($lead)->post(route('settings.consent.approve', $v2))->assertRedirect();

        $this->assertSame(ContentStatus::Retired, $v1->fresh()->status);
        $this->assertSame(ContentStatus::Approved, $v2->fresh()->status);

        $this->actingAs($admin)->put(route('settings.consent.update', $v2), [
            'body' => 'Trying to edit approved text',
        ])->assertRedirect();
        $this->assertSame('Draft version two consent text.', $v2->fresh()->body);
    }

    public function test_settings_get_returns_seeded_defaults_and_change_clears_cache_and_audits(): void
    {
        $this->assertSame(10, Settings::get('mothers.min_age_years'));
        $this->assertSame(['state', 'county', 'payam', 'boma'], Settings::get('areas.enabled_levels'));

        $admin = $this->admin();
        $this->actingAs($admin);
        Settings::set('mothers.min_age_years', 12);

        $this->assertSame(12, Settings::get('mothers.min_age_years'));
        $this->assertTrue(AuditLog::query()->where('auditable_type', 'system_setting')->exists());
    }

    public function test_logo_upload_shows_on_sidebar_and_login_and_invalid_files_fail(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $logo = UploadedFile::fake()->image('logo.png', 40, 40);

        $this->actingAs($admin)->put(route('settings.system.branding'), [
            'app_name' => 'Ummi Care',
            'primary_color' => '#0d6efd',
            'sidebar_color' => '#343a40',
            'logo' => $logo,
        ])->assertRedirect();

        $path = Settings::get('branding.logo_path');
        $this->assertNotEmpty($path);

        $this->actingAs($admin)->get(route('dashboard'))->assertSee('storage/'.$path, false);
        $this->post(route('logout'));
        $this->get(route('login'))->assertSee('storage/'.$path, false);

        $this->actingAs($admin)->put(route('settings.system.branding'), [
            'app_name' => 'Ummi Care',
            'primary_color' => '#0d6efd',
            'sidebar_color' => '#343a40',
            'logo' => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('logo');

        $this->actingAs($admin)->put(route('settings.system.branding'), [
            'app_name' => 'Ummi Care',
            'primary_color' => '#0d6efd',
            'sidebar_color' => '#343a40',
            'logo' => UploadedFile::fake()->create('big.png', 1200, 'image/png'),
        ])->assertSessionHasErrors('logo');
    }

    public function test_primary_colour_changes_css_variable_and_invalid_hex_fails(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('settings.system.branding'), [
            'app_name' => 'Ummi Care',
            'primary_color' => '#112233',
            'sidebar_color' => '#343a40',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('--uc-primary: #112233', false)
            ->assertSee('--uc-sidebar: #343a40', false)
            ->assertDontSee('bg-body-secondary', false);

        $this->actingAs($admin)->put(route('settings.system.branding'), [
            'app_name' => 'Ummi Care',
            'primary_color' => '#112233',
            'sidebar_color' => '#3385d7',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('--uc-sidebar: #3385d7', false)
            ->assertSee('--uc-sidebar-text:', false);

        $this->actingAs($admin)->put(route('settings.system.branding'), [
            'app_name' => 'Ummi Care',
            'primary_color' => 'blue',
            'sidebar_color' => '#343a40',
        ])->assertSessionHasErrors('primary_color');
    }

    public function test_reset_to_default_restores_adminlte_defaults_and_app_name(): void
    {
        $admin = $this->admin();
        Settings::set('branding.app_name', 'Other Name');
        Settings::set('branding.primary_color', '#112233');

        $this->actingAs($admin)->post(route('settings.system.branding.reset'))->assertRedirect();

        $this->assertSame('Ummi Care', Settings::get('branding.app_name'));
        $this->assertSame('#0d6efd', Settings::get('branding.primary_color'));
        $this->assertSame('#343a40', Settings::get('branding.sidebar_color'));
        $this->assertNull(Settings::get('branding.logo_path'));

        $this->actingAs($admin)->get(route('dashboard'))->assertSee('Ummi Care');
    }

    public function test_branding_page_shows_recommended_themes_and_a_theme_can_be_saved(): void
    {
        $admin = $this->admin();
        $themes = app(BrandingService::class)->themes();

        $this->actingAs($admin)->get(route('settings.system.index'))
            ->assertOk()
            ->assertSee(__('settings.recommended_themes'))
            ->assertSee(__('settings.theme_care_teal'))
            ->assertSee('data-brand-theme="care_teal"', false);

        foreach ($themes as $theme) {
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $theme['primary']);
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $theme['sidebar']);
            $this->assertNull(app(BrandingService::class)->contrastWarning($theme['primary']), $theme['key']);
        }

        $teal = collect($themes)->firstWhere('key', 'care_teal');

        $this->actingAs($admin)->put(route('settings.system.branding'), [
            'app_name' => 'Ummi Care',
            'primary_color' => $teal['primary'],
            'sidebar_color' => $teal['sidebar'],
        ])->assertRedirect();

        $this->assertSame($teal['primary'], Settings::get('branding.primary_color'));
        $this->assertSame($teal['sidebar'], Settings::get('branding.sidebar_color'));
        $this->assertSame('care_teal', app(BrandingService::class)->matchingThemeKey($teal['primary'], $teal['sidebar']));

        $this->actingAs($admin)->get(route('settings.system.index'))
            ->assertSee('data-brand-theme="care_teal"', false)
            ->assertSee('is-selected', false);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('--uc-primary: '.$teal['primary'], false)
            ->assertSee('--uc-sidebar: '.$teal['sidebar'], false)
            ->assertSee('--bs-link-color-rgb:', false);
    }
}

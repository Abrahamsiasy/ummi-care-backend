<?php

namespace App\Services;

use App\Enums\SettingType;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Settings
{
    public const CACHE_KEY = 'system_settings';

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (! self::tableReady()) {
            return self::defaults();
        }

        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $values = self::defaults();

            foreach (SystemSetting::query()->get() as $setting) {
                $values[$setting->key] = self::cast($setting->type, $setting->value);
            }

            return $values;
        });
    }

    public static function set(string $key, mixed $value): void
    {
        $setting = SystemSetting::query()->where('key', $key)->firstOrFail();
        $old = $setting->value;
        $setting->value = $value;
        $setting->updated_by = auth()->id();
        $setting->save();

        self::forget();
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $allowDraft = ! app()->environment('production');

        return [
            'areas.enabled_levels' => ['state', 'county', 'payam', 'boma'],
            'mothers.id_format' => '{FACILITY_CODE}-{YY}-{SEQ5}',
            'auth.two_factor_required_roles' => ['super_admin', 'admin', 'clinical_lead'],
            'mothers.min_age_years' => 10,
            'mothers.max_age_years' => 60,
            'pregnancy.edd_days_from_lmp' => 280,
            'pregnancy.max_gestation_weeks' => 45,
            'schedule.allow_draft_templates' => $allowDraft,
            'visits.edit_lock_hours' => 48,
            'sms.reminder_days_before' => [2],
            'sms.missed_visit_after_days' => 1,
            'sms.send_window_start' => '08:00',
            'sms.send_window_end' => '19:00',
            'sms.weekly_tip_day' => 'monday',
            'sms.max_per_mother_per_day' => 2,
            'sms.enabled' => false,
            'staff_documents.expiry_alert_days' => [60, 30, 7],
            'staff.allow_self_upload' => true,
            'staff.block_on_invalid_licence' => false,
            'reports.small_number_suppression' => 5,
            'reports.partner_sees_restricted_counts' => false,
            'sync.max_batch_size' => 200,
            'mother_app.login_method' => 'phone_pin',
            'mother_app.enabled' => false,
            'alerts.bp_systolic_high' => 140,
            'alerts.bp_diastolic_high' => 90,
            'alerts.baby_temperature_high' => 37.5,
            'alerts.baby_temperature_low' => 35.5,
            'alerts.baby_respiratory_rate_high' => 60,
            'alerts.temperature_high' => null,
            'alerts.temperature_low' => null,
            'alerts.pulse_high' => null,
            'alerts.fetal_hr_low' => null,
            'alerts.fetal_hr_high' => null,
            'alerts.sms_supervisors_on_emergency' => true,
            'followup.max_attempts' => 3,
            'followup.due_days' => ['emergency' => 0, 'urgent' => 1, 'routine' => 7],
            'sms.fallback_to_english' => true,
            'sms.tips_pregnancy_from_week' => 12,
            'sms.tips_baby_to_week' => 52,
            'sms.project_phone' => '',
            'schedule.pnc_after_early_loss' => true,
            'privacy.withdrawn_review_days' => 30,
            'api.min_app_version' => '1.0.0',
            'api.token_days' => 30,
            'clinical.preterm_weeks' => 37,
            'clinical.low_birth_weight_g' => 2500,
            'clinical.birth_count_min_weeks' => 28,
            'clinical.muac_from_months' => 6,
            'growth.weight_drop_after_days' => 14,
            'deliveries.recorded_late_after_days' => 7,
            'branding.app_name' => 'Ummi Care',
            'branding.logo_path' => null,
            'branding.favicon_path' => null,
            'branding.primary_color' => '#0d6efd',
            'branding.sidebar_color' => '#343a40',
            'website.contact_email' => '',
            'website.contact_phone' => '',
            'website.address' => '',
            'website.city' => '',
            'website.country' => 'South Sudan',
            'website.organisation' => '',
            'website.terms' => '',
            'website.privacy' => '',
            'website.show_members_on_home' => true,
            'website.show_members_in_nav' => false,
            'website.seo_title' => '',
            'website.seo_description' => '',
            'mail.mailer' => 'env',
            'mail.host' => '',
            'mail.port' => 587,
            'mail.username' => '',
            'mail.password' => '',
            'mail.encryption' => 'tls',
            'mail.from_address' => '',
            'mail.from_name' => '',
            'mail.notify_email' => '',
            'pricing.currency' => '',
            'pricing.per_clinic_month' => '',
            'pricing.per_mother_month' => '',
            'pricing.setup_fee' => '',
            'pricing.sms_per_message' => '',
        ];
    }

    public static function branding(): array
    {
        return [
            'app_name' => self::get('branding.app_name', 'Ummi Care'),
            'logo_path' => self::get('branding.logo_path'),
            'favicon_path' => self::get('branding.favicon_path'),
            'primary_color' => self::get('branding.primary_color', '#0d6efd'),
            'sidebar_color' => self::get('branding.sidebar_color', '#343a40'),
        ];
    }

    private static function tableReady(): bool
    {
        try {
            return Schema::hasTable('system_settings');
        } catch (\Throwable) {
            return false;
        }
    }

    private static function cast(SettingType $type, mixed $value): mixed
    {
        return match ($type) {
            SettingType::Int => $value === null ? null : (int) $value,
            SettingType::Bool => (bool) $value,
            SettingType::String, SettingType::Time => $value === null ? null : (string) $value,
            SettingType::List, SettingType::Json => $value,
        };
    }
}

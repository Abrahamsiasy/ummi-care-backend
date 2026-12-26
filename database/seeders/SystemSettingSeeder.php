<?php

namespace Database\Seeders;

use App\Enums\SettingType;
use App\Models\SystemSetting;
use App\Services\Settings;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->definitions() as $key => $definition) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $definition['value'],
                    'type' => $definition['type'],
                    'group' => $definition['group'],
                    'description' => $definition['description'],
                ],
            );
        }

        Settings::forget();
    }

    /**
     * @return array<string, array{value: mixed, type: SettingType, group: string, description: string}>
     */
    private function definitions(): array
    {
        $defaults = Settings::defaults();

        $meta = [
            'areas.enabled_levels' => [SettingType::List, 'areas', 'Enabled area levels, top to bottom.'],
            'mothers.id_format' => [SettingType::String, 'mothers', 'Mother ID number format.'],
            'auth.two_factor_required_roles' => [SettingType::List, 'auth', 'Roles that must use two-factor login.'],
            'mothers.min_age_years' => [SettingType::Int, 'mothers', 'Lowest plausible mother age.'],
            'mothers.max_age_years' => [SettingType::Int, 'mothers', 'Highest plausible mother age.'],
            'pregnancy.edd_days_from_lmp' => [SettingType::Int, 'pregnancy', 'Days from LMP to expected delivery.'],
            'pregnancy.max_gestation_weeks' => [SettingType::Int, 'pregnancy', 'Highest plausible gestation in weeks.'],
            'schedule.allow_draft_templates' => [SettingType::Bool, 'schedule', 'Allow draft schedule templates.'],
            'visits.edit_lock_hours' => [SettingType::Int, 'visits', 'Hours after which a visit is locked.'],
            'sms.reminder_days_before' => [SettingType::List, 'sms', 'Days before a visit to send a reminder.'],
            'sms.missed_visit_after_days' => [SettingType::Int, 'sms', 'Days after a missed visit to send a message.'],
            'sms.send_window_start' => [SettingType::Time, 'sms', 'Earliest SMS send time.'],
            'sms.send_window_end' => [SettingType::Time, 'sms', 'Latest SMS send time.'],
            'sms.weekly_tip_day' => [SettingType::String, 'sms', 'Weekday for weekly tips.'],
            'sms.max_per_mother_per_day' => [SettingType::Int, 'sms', 'Maximum SMS per mother per day.'],
            'sms.enabled' => [SettingType::Bool, 'sms', 'Turn SMS sending on.'],
            'staff_documents.expiry_alert_days' => [SettingType::List, 'staff', 'Days before expiry to alert.'],
            'staff.allow_self_upload' => [SettingType::Bool, 'staff', 'Allow staff to upload their own documents.'],
            'staff.block_on_invalid_licence' => [SettingType::Bool, 'staff', 'Block work when a licence is invalid.'],
            'reports.small_number_suppression' => [SettingType::Int, 'reports', 'Hide counts below this number.'],
            'reports.partner_sees_restricted_counts' => [SettingType::Bool, 'reports', 'Partners may see restricted counts.'],
            'sync.max_batch_size' => [SettingType::Int, 'sync', 'Maximum sync batch size.'],
            'mother_app.login_method' => [SettingType::String, 'mother_app', 'Mother app login method.'],
            'mother_app.enabled' => [SettingType::Bool, 'mother_app', 'Turn the mother app on.'],
            'alerts.bp_systolic_high' => [SettingType::Int, 'alerts', 'High systolic blood pressure alert.'],
            'alerts.bp_diastolic_high' => [SettingType::Int, 'alerts', 'High diastolic blood pressure alert.'],
            'alerts.baby_temperature_high' => [SettingType::Json, 'alerts', 'High baby temperature alert.'],
            'alerts.baby_temperature_low' => [SettingType::Json, 'alerts', 'Low baby temperature alert.'],
            'alerts.baby_respiratory_rate_high' => [SettingType::Int, 'alerts', 'High baby breathing rate alert.'],
            'alerts.temperature_high' => [SettingType::Json, 'alerts', 'High mother temperature alert. TODO TC-37: value not confirmed.'],
            'alerts.temperature_low' => [SettingType::Json, 'alerts', 'Low mother temperature alert. TODO TC-37: value not confirmed.'],
            'alerts.pulse_high' => [SettingType::Json, 'alerts', 'High mother pulse alert. TODO TC-37: value not confirmed.'],
            'alerts.fetal_hr_low' => [SettingType::Json, 'alerts', 'Low fetal heart rate alert. TODO TC-37: value not confirmed.'],
            'alerts.fetal_hr_high' => [SettingType::Json, 'alerts', 'High fetal heart rate alert. TODO TC-37: value not confirmed.'],
            'alerts.sms_supervisors_on_emergency' => [SettingType::Bool, 'alerts', 'SMS supervisors on emergency signs.'],
            'followup.max_attempts' => [SettingType::Int, 'followup', 'Follow-up attempts before unreachable.'],
            'followup.due_days' => [SettingType::Json, 'followup', 'Days until follow-up by urgency.'],
            'sms.fallback_to_english' => [SettingType::Bool, 'sms', 'Use English when a translation is missing.'],
            'sms.tips_pregnancy_from_week' => [SettingType::Int, 'sms', 'First pregnancy week for tips.'],
            'sms.tips_baby_to_week' => [SettingType::Int, 'sms', 'Last baby week for tips.'],
            'sms.project_phone' => [SettingType::String, 'sms', 'Project phone shown in SMS templates.'],
            'schedule.pnc_after_early_loss' => [SettingType::Bool, 'schedule', 'Create postnatal checks after an early loss.'],
            'privacy.withdrawn_review_days' => [SettingType::Int, 'privacy', 'Days to review withdrawn consent.'],
            'api.min_app_version' => [SettingType::String, 'api', 'Minimum accepted app version.'],
            'api.token_days' => [SettingType::Int, 'api', 'API token lifetime in days.'],
            'clinical.preterm_weeks' => [SettingType::Int, 'clinical', 'Preterm birth before this many weeks.'],
            'clinical.low_birth_weight_g' => [SettingType::Int, 'clinical', 'Low birth weight under this grams.'],
            'clinical.birth_count_min_weeks' => [SettingType::Int, 'clinical', 'Minimum weeks for a birth to count.'],
            'clinical.muac_from_months' => [SettingType::Int, 'clinical', 'Age in months when MUAC is recorded.'],
            'growth.weight_drop_after_days' => [SettingType::Int, 'growth', 'Days after which a weight drop warns.'],
            'deliveries.recorded_late_after_days' => [SettingType::Int, 'deliveries', 'Days after which a delivery is recorded late.'],
            'branding.app_name' => [SettingType::String, 'branding', 'Application name shown in the layout.'],
            'branding.logo_path' => [SettingType::String, 'branding', 'Logo file on the public disk.'],
            'branding.favicon_path' => [SettingType::String, 'branding', 'Favicon file on the public disk.'],
            'branding.primary_color' => [SettingType::String, 'branding', 'Primary brand colour.'],
            'branding.sidebar_color' => [SettingType::String, 'branding', 'Sidebar brand colour.'],
            'website.contact_email' => [SettingType::String, 'website', 'Public contact email shown on the website.'],
            'website.contact_phone' => [SettingType::String, 'website', 'Public contact phone shown on the website.'],
            'website.address' => [SettingType::String, 'website', 'Public street address or office location.'],
            'website.city' => [SettingType::String, 'website', 'Public city or area.'],
            'website.country' => [SettingType::String, 'website', 'Public country.'],
            'website.organisation' => [SettingType::String, 'website', 'Organisation name shown on the website, if confirmed.'],
            'website.terms' => [SettingType::String, 'website', 'Website terms and conditions. Empty uses the default text.'],
            'website.privacy' => [SettingType::String, 'website', 'Website privacy notice. Empty uses the default text.'],
            'website.show_members_on_home' => [SettingType::Bool, 'website', 'Show published members on the public home page.'],
            'website.show_members_in_nav' => [SettingType::Bool, 'website', 'Show the Team link in the public website navigation.'],
            'website.seo_title' => [SettingType::String, 'website', 'Home page title for search and AI indexes. Empty uses the default.'],
            'website.seo_description' => [SettingType::String, 'website', 'Home page description for search and AI indexes. Empty uses the default.'],
            'mail.mailer' => [SettingType::String, 'mail', 'Mail transport: env uses the server file, log writes locally, smtp sends through a mail server.'],
            'mail.host' => [SettingType::String, 'mail', 'SMTP host.'],
            'mail.port' => [SettingType::Int, 'mail', 'SMTP port.'],
            'mail.username' => [SettingType::String, 'mail', 'SMTP username.'],
            'mail.password' => [SettingType::String, 'mail', 'SMTP password, stored encrypted.'],
            'mail.encryption' => [SettingType::String, 'mail', 'SMTP encryption: none, tls, or ssl.'],
            'mail.from_address' => [SettingType::String, 'mail', 'From address for website mail. Empty uses the server file.'],
            'mail.from_name' => [SettingType::String, 'mail', 'From name for website mail. Empty uses the app name.'],
            'mail.notify_email' => [SettingType::String, 'mail', 'Inbox that receives Partner with us notices. Empty uses the website contact email.'],
            'pricing.currency' => [SettingType::String, 'pricing', 'Currency for organisation prices. Empty until decided.'],
            'pricing.per_clinic_month' => [SettingType::String, 'pricing', 'Price per clinic per month. Empty until decided.'],
            'pricing.per_mother_month' => [SettingType::String, 'pricing', 'Price per active mother per month. Empty until decided.'],
            'pricing.setup_fee' => [SettingType::String, 'pricing', 'One-time setup and training fee per new clinic. Empty until decided.'],
            'pricing.sms_per_message' => [SettingType::String, 'pricing', 'SMS price per message. Empty until decided.'],
        ];

        $definitions = [];
        foreach ($defaults as $key => $value) {
            [$type, $group, $description] = $meta[$key];
            $definitions[$key] = compact('value', 'type', 'group', 'description');
        }

        return $definitions;
    }
}

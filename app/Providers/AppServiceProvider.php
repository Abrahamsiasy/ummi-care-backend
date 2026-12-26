<?php

namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Enums\RoleName;
use App\Models\Allergy;
use App\Models\AllergyType;
use App\Models\AncDetail;
use App\Models\AncFetalObservation;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Baby;
use App\Models\BabyCheckupDetail;
use App\Models\Complication;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\Consent;
use App\Models\ConsentText;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\DangerSign;
use App\Models\Delivery;
use App\Models\Device;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\FollowupAttempt;
use App\Models\GrowthMeasurement;
use App\Models\HealthCondition;
use App\Models\Illness;
use App\Models\IllnessType;
use App\Models\LabResult;
use App\Models\LabTestType;
use App\Models\Language;
use App\Models\Lookup;
use App\Models\MailboxMessage;
use App\Models\Medication;
use App\Models\MedicationCatalog;
use App\Models\MessageTemplate;
use App\Models\MissedVisitFollowup;
use App\Models\MissedVisitReason;
use App\Models\Mother;
use App\Models\MotherAccount;
use App\Models\MotherMidwifeAssignment;
use App\Models\MotherRiskFactor;
use App\Models\MotherTransfer;
use App\Models\ObstetricHistory;
use App\Models\Organisation;
use App\Models\PartnerOrganization;
use App\Models\PncDetail;
use App\Models\Pregnancy;
use App\Models\Referral;
use App\Models\ReferralReason;
use App\Models\ReportExport;
use App\Models\RiskFactor;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use App\Models\ServiceType;
use App\Models\SmsDeliveryReceipt;
use App\Models\SmsInboundMessage;
use App\Models\SmsMessage;
use App\Models\StaffAssignment;
use App\Models\StaffCadre;
use App\Models\StaffDocument;
use App\Models\StaffDocumentType;
use App\Models\StaffProfile;
use App\Models\SyncConflict;
use App\Models\SyncMutation;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Models\VisitDangerSign;
use App\Models\WebsiteJob;
use App\Models\WebsiteMember;
use App\Models\WebsitePost;
use App\Models\WeeklyTip;
use App\Notifications\Channels\SmsChannel;
use App\Policies\AuditLogPolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\DevicePolicy;
use App\Policies\LookupPolicy;
use App\Policies\MailboxMessagePolicy;
use App\Policies\ReportExportPolicy;
use App\Policies\RolePolicy;
use App\Policies\SyncConflictPolicy;
use App\Policies\WebsiteJobPolicy;
use App\Policies\WebsiteMemberPolicy;
use App\Policies\WebsitePostPolicy;
use App\Services\LookupService;
use App\Services\MailSettingsService;
use App\Services\Settings;
use App\Services\WebsiteService;
use App\Sms\Gateways\FakeSmsGateway;
use App\Support\LookupRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FakeSmsGateway::class);

        $this->app->singleton(SmsGateway::class, function ($app): SmsGateway {
            $driver = (string) config('sms.driver', 'log');
            $class = config('sms.drivers.'.$driver.'.class');
            if (! is_string($class) || ! class_exists($class)) {
                $class = config('sms.drivers.log.class');
            }

            return $app->make($class);
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        app(MailSettingsService::class)->apply();

        Notification::extend('sms', fn ($app) => $app->make(SmsChannel::class));

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole(RoleName::SuperAdmin) ? true : null;
        });

        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(ReportExport::class, ReportExportPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Device::class, DevicePolicy::class);
        Gate::policy(SyncConflict::class, SyncConflictPolicy::class);
        Gate::policy(ContactMessage::class, ContactMessagePolicy::class);
        Gate::policy(MailboxMessage::class, MailboxMessagePolicy::class);
        Gate::policy(WebsiteMember::class, WebsiteMemberPolicy::class);
        Gate::policy(WebsitePost::class, WebsitePostPolicy::class);
        Gate::policy(WebsiteJob::class, WebsiteJobPolicy::class);

        Gate::define('viewApiDocs', fn () => app()->environment(['local', 'staging']));

        RateLimiter::for('api-login', function (Request $request) {
            $login = (string) ($request->input('login') ?: $request->input('phone') ?: 'unknown');

            return Limit::perMinute(5)->by(strtolower($login).'|'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            $token = $request->user()?->currentAccessToken()?->id;

            return Limit::perMinute(120)->by($token ?: $request->ip());
        });

        RateLimiter::for('landing-contact', function (Request $request) {
            return Limit::perMinutes(10, 5)->by($request->ip());
        });

        foreach (LookupRegistry::all() as $model) {
            Gate::policy($model, LookupPolicy::class);
        }
        Gate::policy(Lookup::class, LookupPolicy::class);

        Relation::enforceMorphMap([
            'user' => User::class,
            'area' => Area::class,
            'facility' => Facility::class,
            'partner_organization' => PartnerOrganization::class,
            'organisation' => Organisation::class,
            'language' => Language::class,
            'consent_text' => ConsentText::class,
            'system_setting' => SystemSetting::class,
            'schedule_template' => ScheduleTemplate::class,
            'schedule_template_item' => ScheduleTemplateItem::class,
            'message_template' => MessageTemplate::class,
            'weekly_tip' => WeeklyTip::class,
            'facility_type' => FacilityType::class,
            'service_type' => ServiceType::class,
            'condition_type' => ConditionType::class,
            'complication_type' => ComplicationType::class,
            'medication_catalog' => MedicationCatalog::class,
            'allergy_type' => AllergyType::class,
            'vaccine' => Vaccine::class,
            'danger_sign' => DangerSign::class,
            'lab_test_type' => LabTestType::class,
            'risk_factor' => RiskFactor::class,
            'illness_type' => IllnessType::class,
            'referral_reason' => ReferralReason::class,
            'missed_visit_reason' => MissedVisitReason::class,
            'staff_cadre' => StaffCadre::class,
            'staff_document_type' => StaffDocumentType::class,
            'staff_profile' => StaffProfile::class,
            'staff_document' => StaffDocument::class,
            'staff_assignment' => StaffAssignment::class,
            'role' => Role::class,
            'mother' => Mother::class,
            'consent' => Consent::class,
            'obstetric_history' => ObstetricHistory::class,
            'pregnancy' => Pregnancy::class,
            'health_condition' => HealthCondition::class,
            'allergy' => Allergy::class,
            'medication' => Medication::class,
            'complication' => Complication::class,
            'vaccination' => Vaccination::class,
            'mother_risk_factor' => MotherRiskFactor::class,
            'mother_midwife_assignment' => MotherMidwifeAssignment::class,
            'mother_transfer' => MotherTransfer::class,
            'delivery' => Delivery::class,
            'baby' => Baby::class,
            'growth_measurement' => GrowthMeasurement::class,
            'illness' => Illness::class,
            'schedule_item' => ScheduleItem::class,
            'visit' => Visit::class,
            'anc_detail' => AncDetail::class,
            'anc_fetal_observation' => AncFetalObservation::class,
            'pnc_detail' => PncDetail::class,
            'baby_checkup_detail' => BabyCheckupDetail::class,
            'lab_result' => LabResult::class,
            'visit_danger_sign' => VisitDangerSign::class,
            'referral' => Referral::class,
            'missed_visit_followup' => MissedVisitFollowup::class,
            'followup_attempt' => FollowupAttempt::class,
            'sms_message' => SmsMessage::class,
            'sms_delivery_receipt' => SmsDeliveryReceipt::class,
            'sms_inbound_message' => SmsInboundMessage::class,
            'report_export' => ReportExport::class,
            'device' => Device::class,
            'sync_mutation' => SyncMutation::class,
            'sync_conflict' => SyncConflict::class,
            'mother_account' => MotherAccount::class,
            'website_member' => WebsiteMember::class,
            'website_post' => WebsitePost::class,
            'website_job' => WebsiteJob::class,
            'contact_message' => ContactMessage::class,
            'contact_message_reply' => ContactMessageReply::class,
            'mailbox_message' => MailboxMessage::class,
        ]);

        View::composer(['layouts.app', 'layouts.guest', 'layouts.landing', 'layouts.partials.sidebar', 'layouts.partials.topbar', 'auth.login', 'landing.index', 'landing.credits', 'landing.legal', 'landing.funding', 'landing.team', 'landing.posts.index', 'landing.posts.show', 'landing.careers.index', 'landing.careers.show'], function ($view): void {
            $view->with('branding', Settings::branding());
            $view->with('website', app(WebsiteService::class)->publicDetails());
        });

        View::composer('layouts.partials.sidebar', function ($view): void {
            $unread = 0;
            if (auth()->check() && auth()->user()->can('viewAny', ContactMessage::class)) {
                $unread = ContactMessage::query()->whereNull('read_at')->count();
            }
            $view->with('unreadContactMessages', $unread);
        });

        View::composer('layouts.app', function ($view): void {
            $show = auth()->check()
                && (auth()->user()->can('settings.manage') || auth()->user()->can('lookups.approve_clinical'))
                && app(LookupService::class)->hasDraftClinicalLists();

            $view->with('clinicalDraftBanner', $show);
        });
    }
}

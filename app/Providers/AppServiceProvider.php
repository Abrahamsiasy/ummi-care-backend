<?php

namespace App\Providers;

use App\Enums\RoleName;
use App\Models\Allergy;
use App\Models\AllergyType;
use App\Models\AncDetail;
use App\Models\AncFetalObservation;
use App\Models\Area;
use App\Models\Baby;
use App\Models\BabyCheckupDetail;
use App\Models\Complication;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\Consent;
use App\Models\ConsentText;
use App\Models\DangerSign;
use App\Models\Delivery;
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
use App\Models\Medication;
use App\Models\MedicationCatalog;
use App\Models\MessageTemplate;
use App\Models\MissedVisitFollowup;
use App\Models\MissedVisitReason;
use App\Models\Mother;
use App\Models\MotherMidwifeAssignment;
use App\Models\MotherRiskFactor;
use App\Models\MotherTransfer;
use App\Models\ObstetricHistory;
use App\Models\PartnerOrganization;
use App\Models\PncDetail;
use App\Models\Pregnancy;
use App\Models\Referral;
use App\Models\ReferralReason;
use App\Models\RiskFactor;
use App\Models\ScheduleItem;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use App\Models\ServiceType;
use App\Models\StaffAssignment;
use App\Models\StaffCadre;
use App\Models\StaffDocument;
use App\Models\StaffDocumentType;
use App\Models\StaffProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Models\VisitDangerSign;
use App\Models\WeeklyTip;
use App\Policies\LookupPolicy;
use App\Policies\RolePolicy;
use App\Services\LookupService;
use App\Services\Settings;
use App\Support\LookupRegistry;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole(RoleName::SuperAdmin) ? true : null;
        });

        Gate::policy(Role::class, RolePolicy::class);

        foreach (LookupRegistry::all() as $model) {
            Gate::policy($model, LookupPolicy::class);
        }
        Gate::policy(Lookup::class, LookupPolicy::class);

        Relation::enforceMorphMap([
            'user' => User::class,
            'area' => Area::class,
            'facility' => Facility::class,
            'partner_organization' => PartnerOrganization::class,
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
        ]);

        View::composer(['layouts.app', 'layouts.guest', 'layouts.partials.sidebar', 'layouts.partials.topbar', 'auth.login'], function ($view): void {
            $view->with('branding', Settings::branding());
        });

        View::composer('layouts.app', function ($view): void {
            $show = auth()->check()
                && (auth()->user()->can('settings.manage') || auth()->user()->can('lookups.approve_clinical'))
                && app(LookupService::class)->hasDraftClinicalLists();

            $view->with('clinicalDraftBanner', $show);
        });
    }
}

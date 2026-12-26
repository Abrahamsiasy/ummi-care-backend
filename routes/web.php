<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BabyController;
use App\Http\Controllers\ConsentTextController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ExpiringDocumentController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\FollowupController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\MailSettingController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\MotherAccountController;
use App\Http\Controllers\MotherController;
use App\Http\Controllers\MotherRecordController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\PartnerOrganizationController;
use App\Http\Controllers\PricingSettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ScheduleTemplateController;
use App\Http\Controllers\SmsMessageController;
use App\Http\Controllers\SmsWebhookController;
use App\Http\Controllers\StaffAssignmentController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffDocumentController;
use App\Http\Controllers\SyncConflictController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\UsageReportController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\WebsiteJobController;
use App\Http\Controllers\WebsiteMemberController;
use App\Http\Controllers\WebsitePostController;
use App\Http\Controllers\WebsiteSettingController;
use App\Http\Controllers\WeeklyTipController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/sms/{driver}', [SmsWebhookController::class, 'receipt']);
Route::post('/webhooks/sms/{driver}/inbound', [SmsWebhookController::class, 'inbound']);

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/funding', [LandingController::class, 'funding'])->name('landing.funding');
Route::get('/team', [LandingController::class, 'team'])->name('landing.team');
Route::get('/news', [LandingController::class, 'news'])->name('landing.news');
Route::get('/news/{slug}', [LandingController::class, 'newsShow'])->name('landing.news.show');
Route::get('/blog', [LandingController::class, 'blog'])->name('landing.blog');
Route::get('/blog/{slug}', [LandingController::class, 'blogShow'])->name('landing.blog.show');
Route::get('/careers', [LandingController::class, 'careers'])->name('landing.careers');
Route::get('/careers/{slug}', [LandingController::class, 'careerShow'])->name('landing.careers.show');
Route::get('/photo-credits', [LandingController::class, 'credits'])->name('landing.credits');
Route::get('/terms', [LandingController::class, 'terms'])->name('landing.terms');
Route::get('/privacy', [LandingController::class, 'privacy'])->name('landing.privacy');
Route::get('/robots.txt', [LandingController::class, 'robots'])->name('landing.robots');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('landing.sitemap');
Route::get('/feed.xml', [LandingController::class, 'feed'])->name('landing.feed');
Route::get('/llms.txt', [LandingController::class, 'llms'])->name('landing.llms');
Route::post('/contact', [LandingController::class, 'storeContact'])
    ->middleware('throttle:landing-contact')
    ->name('landing.contact');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/forgot-password', [PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/password/change', [PasswordController::class, 'change'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'update'])->name('password.change.update');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/partner', [ReportController::class, 'partner'])->name('reports.partner');
    Route::get('/reports/exports', [ReportExportController::class, 'index'])->name('reports.exports.index');
    Route::get('/reports/exports/{export}/download', [ReportExportController::class, 'download'])->name('reports.exports.download');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::post('/reports/{report}/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');

    Route::get('/contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::get('/contact-messages/compose', [ContactMessageController::class, 'create'])->name('contact-messages.create');
    Route::post('/contact-messages/compose', [ContactMessageController::class, 'send'])->name('contact-messages.send');
    Route::get('/contact-messages/sent/{mailboxMessage}', [ContactMessageController::class, 'showSent'])->name('contact-messages.sent.show');
    Route::get('/contact-messages/{contactMessage}/compose', [ContactMessageController::class, 'compose'])->name('contact-messages.compose');
    Route::get('/contact-messages/{contactMessage}', [ContactMessageController::class, 'show'])->name('contact-messages.show');
    Route::post('/contact-messages/{contactMessage}/reply', [ContactMessageController::class, 'reply'])->name('contact-messages.reply');

    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::get('/staff/expiring', [ExpiringDocumentController::class, 'index'])->name('staff.expiring');
    Route::get('/staff/{staff}', [StaffController::class, 'show'])->name('staff.show');
    Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
    Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::get('/staff/{staff}/photo', [StaffController::class, 'photo'])->name('staff.photo');
    Route::post('/staff/{staff}/deactivate', [StaffController::class, 'deactivate'])->name('staff.deactivate');
    Route::post('/staff/{staff}/reactivate', [StaffController::class, 'reactivate'])->name('staff.reactivate');
    Route::post('/staff/{staff}/unlock', [StaffController::class, 'unlock'])->name('staff.unlock');
    Route::post('/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])->name('staff.reset-password');
    Route::post('/staff/{staff}/documents', [StaffDocumentController::class, 'store'])->name('staff.documents.store');
    Route::post('/staff/{staff}/assignments', [StaffAssignmentController::class, 'store'])->name('staff.assignments.store');
    Route::get('/documents/{document}/download', [StaffDocumentController::class, 'download'])->name('staff.documents.download');
    Route::post('/documents/{document}/verify', [StaffDocumentController::class, 'verify'])->name('staff.documents.verify');
    Route::post('/documents/{document}/reject', [StaffDocumentController::class, 'reject'])->name('staff.documents.reject');
    Route::post('/assignments/{assignment}/end', [StaffAssignmentController::class, 'end'])->name('staff.assignments.end');
    Route::post('/devices/{device}/revoke', [DeviceController::class, 'revoke'])->name('staff.devices.revoke');
    Route::get('/sync-conflicts', [SyncConflictController::class, 'index'])->name('sync-conflicts.index');
    Route::post('/sync-conflicts/{syncConflict}/keep', [SyncConflictController::class, 'keepServer'])->name('sync-conflicts.keep');
    Route::post('/sync-conflicts/{syncConflict}/apply', [SyncConflictController::class, 'applyClient'])->name('sync-conflicts.apply');

    Route::get('/mothers', [MotherController::class, 'index'])->name('mothers.index');
    Route::get('/mothers/create', [MotherController::class, 'create'])->name('mothers.create');
    Route::post('/mothers', [MotherController::class, 'store'])->name('mothers.store');
    Route::post('/mothers/duplicates', [MotherController::class, 'checkDuplicates'])->name('mothers.duplicates');
    Route::get('/mothers/anonymise', [MotherController::class, 'anonymiseIndex'])->name('mothers.anonymise.index');
    Route::get('/mothers/{mother}', [MotherController::class, 'show'])->name('mothers.show');
    Route::get('/mothers/{mother}/edit', [MotherController::class, 'edit'])->name('mothers.edit');
    Route::put('/mothers/{mother}', [MotherController::class, 'update'])->name('mothers.update');
    Route::delete('/mothers/{mother}', [MotherController::class, 'destroy'])->name('mothers.destroy');
    Route::post('/mothers/{mother}/anonymise', [MotherController::class, 'anonymise'])->name('mothers.anonymise');
    Route::post('/mothers/{mother}/consents', [MotherRecordController::class, 'storeConsent'])->name('mothers.consents.store');
    Route::post('/mothers/{mother}/consents/withdraw', [MotherRecordController::class, 'withdrawConsent'])->name('mothers.consents.withdraw');
    Route::post('/mothers/{mother}/history', [MotherRecordController::class, 'saveHistory'])->name('mothers.history');
    Route::post('/mothers/{mother}/conditions', [MotherRecordController::class, 'storeCondition'])->name('mothers.conditions.store');
    Route::post('/mothers/{mother}/conditions/{condition}/resolve', [MotherRecordController::class, 'resolveCondition'])->name('mothers.conditions.resolve');
    Route::post('/mothers/{mother}/allergies', [MotherRecordController::class, 'storeAllergy'])->name('mothers.allergies.store');
    Route::post('/mothers/{mother}/medications', [MotherRecordController::class, 'storeMedication'])->name('mothers.medications.store');
    Route::post('/mothers/{mother}/medications/{medication}/stop', [MotherRecordController::class, 'stopMedication'])->name('mothers.medications.stop');
    Route::post('/mothers/{mother}/complications', [MotherRecordController::class, 'storeComplication'])->name('mothers.complications.store');
    Route::post('/mothers/{mother}/vaccinations', [MotherRecordController::class, 'storeVaccination'])->name('mothers.vaccinations.store');
    Route::post('/mothers/{mother}/pregnancy', [MotherRecordController::class, 'updatePregnancy'])->name('mothers.pregnancy.update');
    Route::post('/mothers/{mother}/pregnancy/end', [MotherRecordController::class, 'endPregnancy'])->name('mothers.pregnancy.end');
    Route::post('/mothers/{mother}/risk', [MotherRecordController::class, 'overrideRisk'])->name('mothers.risk');
    Route::post('/mothers/{mother}/risk/auto', [MotherRecordController::class, 'returnRisk'])->name('mothers.risk.auto');
    Route::post('/mothers/{mother}/assignments', [MotherRecordController::class, 'assignMidwife'])->name('mothers.assignments.store');
    Route::post('/mothers/{mother}/assignments/primary', [MotherRecordController::class, 'changePrimary'])->name('mothers.assignments.primary');
    Route::post('/mothers/{mother}/assignments/{assignment}/end', [MotherRecordController::class, 'endAssignment'])->name('mothers.assignments.end');
    Route::get('/mothers/{mother}/transfer', [MotherRecordController::class, 'transferForm'])->name('mothers.transfer');
    Route::post('/mothers/{mother}/transfer', [MotherRecordController::class, 'transfer'])->name('mothers.transfer.store');
    Route::post('/mothers/{mother}/status', [MotherRecordController::class, 'changeStatus'])->name('mothers.status');
    Route::post('/mothers/{mother}/pin', [MotherAccountController::class, 'store'])->name('mothers.pin');
    Route::get('/mothers/{mother}/deliveries/create', [DeliveryController::class, 'create'])->name('deliveries.create');
    Route::post('/mothers/{mother}/deliveries', [DeliveryController::class, 'store'])->name('deliveries.store');
    Route::get('/deliveries/{delivery}/edit', [DeliveryController::class, 'edit'])->name('deliveries.edit');
    Route::put('/deliveries/{delivery}', [DeliveryController::class, 'update'])->name('deliveries.update');
    Route::delete('/deliveries/{delivery}', [DeliveryController::class, 'destroy'])->name('deliveries.destroy');
    Route::post('/deliveries/{delivery}/babies', [DeliveryController::class, 'addBaby'])->name('deliveries.babies.store');

    Route::get('/babies', [BabyController::class, 'index'])->name('babies.index');
    Route::get('/babies/{baby}', [BabyController::class, 'show'])->name('babies.show');
    Route::put('/babies/{baby}', [BabyController::class, 'update'])->name('babies.update');
    Route::put('/babies/{baby}/birth', [BabyController::class, 'updateBirth'])->name('babies.birth');
    Route::post('/babies/{baby}/status', [BabyController::class, 'changeStatus'])->name('babies.status');
    Route::post('/babies/{baby}/growth', [BabyController::class, 'storeGrowth'])->name('babies.growth.store');
    Route::post('/babies/{baby}/illnesses', [BabyController::class, 'storeIllness'])->name('babies.illnesses.store');
    Route::post('/babies/{baby}/conditions', [BabyController::class, 'storeCondition'])->name('babies.conditions.store');
    Route::post('/babies/{baby}/allergies', [BabyController::class, 'storeAllergy'])->name('babies.allergies.store');
    Route::post('/babies/{baby}/medications', [BabyController::class, 'storeMedication'])->name('babies.medications.store');
    Route::post('/babies/{baby}/complications', [BabyController::class, 'storeComplication'])->name('babies.complications.store');
    Route::post('/babies/{baby}/vaccinations', [BabyController::class, 'storeVaccination'])->name('babies.vaccinations.store');
    Route::delete('/babies/{baby}', [BabyController::class, 'destroy'])->name('babies.destroy');

    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/create', [VisitController::class, 'create'])->name('visits.create');
    Route::post('/visits', [VisitController::class, 'store'])->name('visits.store');
    Route::get('/visits/joint', [VisitController::class, 'createJoint'])->name('visits.joint.create');
    Route::post('/visits/joint', [VisitController::class, 'storeJoint'])->name('visits.joint.store');
    Route::get('/visits/{visit}', [VisitController::class, 'show'])->name('visits.show');
    Route::get('/visits/{visit}/edit', [VisitController::class, 'edit'])->name('visits.edit');
    Route::put('/visits/{visit}', [VisitController::class, 'update'])->name('visits.update');
    Route::delete('/visits/{visit}', [VisitController::class, 'destroy'])->name('visits.destroy');
    Route::post('/visits/{visit}/review-duplicate', [VisitController::class, 'reviewDuplicate'])->name('visits.duplicate');

    Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
    Route::get('/referrals/{referral}', [ReferralController::class, 'show'])->name('referrals.show');
    Route::put('/referrals/{referral}', [ReferralController::class, 'update'])->name('referrals.update');

    Route::get('/followups', [FollowupController::class, 'index'])->name('followups.index');
    Route::post('/followups/{followup}/attempts', [FollowupController::class, 'storeAttempt'])->name('followups.attempt');
    Route::post('/followups/{followup}/close', [FollowupController::class, 'close'])->name('followups.close');

    Route::get('/sms', [SmsMessageController::class, 'index'])->name('sms.index');
    Route::get('/sms/{smsMessage}', [SmsMessageController::class, 'show'])->name('sms.show');
    Route::post('/mothers/{mother}/sms', [SmsMessageController::class, 'storeManual'])->name('mothers.sms.store');

    Route::get('/schedules/worklist', [ScheduleController::class, 'worklist'])->name('schedules.worklist');
    Route::get('/schedules/pending', [ScheduleController::class, 'pending'])->name('schedules.pending');
    Route::post('/mothers/{mother}/schedule', [ScheduleController::class, 'storeMotherItem'])->name('mothers.schedule.store');
    Route::post('/babies/{baby}/schedule', [ScheduleController::class, 'storeBabyItem'])->name('babies.schedule.store');
    Route::post('/schedule-items/{scheduleItem}/reschedule', [ScheduleController::class, 'reschedule'])->name('schedules.reschedule');
    Route::post('/schedule-items/{scheduleItem}/cancel', [ScheduleController::class, 'cancel'])->name('schedules.cancel');
    Route::post('/schedule-items/{scheduleItem}/complete', [ScheduleController::class, 'complete'])->name('schedules.complete');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/documents', [ProfileController::class, 'uploadDocument'])->name('profile.documents.store');

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('areas', [AreaController::class, 'index'])->name('areas.index');
        Route::get('areas/create', [AreaController::class, 'create'])->name('areas.create');
        Route::post('areas', [AreaController::class, 'store'])->name('areas.store');
        Route::get('areas/import', [AreaController::class, 'importForm'])->name('areas.import.form');
        Route::post('areas/import', [AreaController::class, 'import'])->name('areas.import');
        Route::get('areas/{area}/edit', [AreaController::class, 'edit'])->name('areas.edit');
        Route::put('areas/{area}', [AreaController::class, 'update'])->name('areas.update');
        Route::delete('areas/{area}', [AreaController::class, 'destroy'])->name('areas.destroy');
        Route::post('areas/{area}/deactivate', [AreaController::class, 'deactivate'])->name('areas.deactivate');

        Route::get('facilities', [FacilityController::class, 'index'])->name('facilities.index');
        Route::get('facilities/create', [FacilityController::class, 'create'])->name('facilities.create');
        Route::post('facilities', [FacilityController::class, 'store'])->name('facilities.store');
        Route::get('facilities/import', [FacilityController::class, 'importForm'])->name('facilities.import.form');
        Route::post('facilities/import', [FacilityController::class, 'import'])->name('facilities.import');
        Route::get('facilities/{facility}', [FacilityController::class, 'show'])->name('facilities.show');
        Route::get('facilities/{facility}/edit', [FacilityController::class, 'edit'])->name('facilities.edit');
        Route::put('facilities/{facility}', [FacilityController::class, 'update'])->name('facilities.update');
        Route::delete('facilities/{facility}', [FacilityController::class, 'destroy'])->name('facilities.destroy');

        Route::resource('partners', PartnerOrganizationController::class)->except(['show'])->parameters(['partners' => 'partner_organization']);
        Route::resource('organisations', OrganisationController::class);
        Route::get('pricing', [PricingSettingController::class, 'edit'])->name('pricing.edit');
        Route::put('pricing', [PricingSettingController::class, 'update'])->name('pricing.update');
        Route::get('usage', [UsageReportController::class, 'index'])->name('usage.index');
        Route::get('usage/csv', [UsageReportController::class, 'csv'])->name('usage.csv');
        Route::get('usage/pdf', [UsageReportController::class, 'pdf'])->name('usage.pdf');
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::resource('languages', LanguageController::class)->except(['show', 'destroy']);

        Route::get('consent', [ConsentTextController::class, 'index'])->name('consent.index');
        Route::get('consent/create', [ConsentTextController::class, 'create'])->name('consent.create');
        Route::post('consent', [ConsentTextController::class, 'store'])->name('consent.store');
        Route::get('consent/{consent_text}/edit', [ConsentTextController::class, 'edit'])->name('consent.edit');
        Route::put('consent/{consent_text}', [ConsentTextController::class, 'update'])->name('consent.update');
        Route::post('consent/{consent_text}/approve', [ConsentTextController::class, 'approve'])->name('consent.approve');

        Route::get('website', [WebsiteSettingController::class, 'edit'])->name('website.edit');
        Route::put('website', [WebsiteSettingController::class, 'update'])->name('website.update');
        Route::get('mail', [MailSettingController::class, 'edit'])->name('mail.edit');
        Route::put('mail', [MailSettingController::class, 'update'])->name('mail.update');
        Route::resource('members', WebsiteMemberController::class)->except(['show'])->parameters(['members' => 'member']);
        Route::resource('posts', WebsitePostController::class)->except(['show']);
        Route::resource('jobs', WebsiteJobController::class)->except(['show']);

        Route::get('system', [SystemSettingController::class, 'index'])->name('system.index');
        Route::put('system', [SystemSettingController::class, 'update'])->name('system.update');
        Route::put('system/branding', [SystemSettingController::class, 'updateBranding'])->name('system.branding');
        Route::post('system/branding/reset', [SystemSettingController::class, 'resetBranding'])->name('system.branding.reset');

        Route::get('lookups', [LookupController::class, 'index'])->name('lookups.index');
        Route::get('lookups/{list}', [LookupController::class, 'show'])->name('lookups.show');
        Route::get('lookups/{list}/create', [LookupController::class, 'create'])->name('lookups.create');
        Route::post('lookups/{list}', [LookupController::class, 'store'])->name('lookups.store');
        Route::get('lookups/{list}/{id}/edit', [LookupController::class, 'edit'])->name('lookups.edit');
        Route::put('lookups/{list}/{id}', [LookupController::class, 'update'])->name('lookups.update');
        Route::delete('lookups/{list}/{id}', [LookupController::class, 'destroy'])->name('lookups.destroy');
        Route::post('lookups/{list}/{id}/approve', [LookupController::class, 'approve'])->name('lookups.approve');
        Route::post('lookups/{list}/approve-all', [LookupController::class, 'approveList'])->name('lookups.approve-list');

        Route::get('schedules', [ScheduleTemplateController::class, 'index'])->name('schedules.index');
        Route::get('schedules/create', [ScheduleTemplateController::class, 'create'])->name('schedules.create');
        Route::post('schedules', [ScheduleTemplateController::class, 'store'])->name('schedules.store');
        Route::get('schedules/{schedule_template}', [ScheduleTemplateController::class, 'show'])->name('schedules.show');
        Route::put('schedules/{schedule_template}', [ScheduleTemplateController::class, 'update'])->name('schedules.update');
        Route::post('schedules/{schedule_template}/items', [ScheduleTemplateController::class, 'storeItem'])->name('schedules.items.store');
        Route::delete('schedules/{schedule_template}/items/{item}', [ScheduleTemplateController::class, 'destroyItem'])->name('schedules.items.destroy');
        Route::post('schedules/{schedule_template}/approve', [ScheduleTemplateController::class, 'approve'])->name('schedules.approve');
        Route::post('schedules/{schedule_template}/copy', [ScheduleTemplateController::class, 'copy'])->name('schedules.copy');
        Route::post('schedules/{schedule_template}/apply', [ScheduleController::class, 'applyTemplate'])->name('schedules.apply');

        Route::get('messages', [MessageTemplateController::class, 'index'])->name('messages.index');
        Route::get('messages/create', [MessageTemplateController::class, 'create'])->name('messages.create');
        Route::post('messages', [MessageTemplateController::class, 'store'])->name('messages.store');
        Route::get('messages/{message_template}/edit', [MessageTemplateController::class, 'edit'])->name('messages.edit');
        Route::put('messages/{message_template}', [MessageTemplateController::class, 'update'])->name('messages.update');
        Route::post('messages/{message_template}/approve', [MessageTemplateController::class, 'approve'])->name('messages.approve');

        Route::get('tips', [WeeklyTipController::class, 'index'])->name('tips.index');
        Route::get('tips/create', [WeeklyTipController::class, 'create'])->name('tips.create');
        Route::post('tips', [WeeklyTipController::class, 'store'])->name('tips.store');
        Route::get('tips/{weekly_tip}/edit', [WeeklyTipController::class, 'edit'])->name('tips.edit');
        Route::put('tips/{weekly_tip}', [WeeklyTipController::class, 'update'])->name('tips.update');
        Route::post('tips/{weekly_tip}/approve', [WeeklyTipController::class, 'approve'])->name('tips.approve');
    });
});

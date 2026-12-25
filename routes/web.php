<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\ConsentTextController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpiringDocumentController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\PartnerOrganizationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScheduleTemplateController;
use App\Http\Controllers\StaffAssignmentController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffDocumentController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\WeeklyTipController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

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
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::resource('languages', LanguageController::class)->except(['show', 'destroy']);

        Route::get('consent', [ConsentTextController::class, 'index'])->name('consent.index');
        Route::get('consent/create', [ConsentTextController::class, 'create'])->name('consent.create');
        Route::post('consent', [ConsentTextController::class, 'store'])->name('consent.store');
        Route::get('consent/{consent_text}/edit', [ConsentTextController::class, 'edit'])->name('consent.edit');
        Route::put('consent/{consent_text}', [ConsentTextController::class, 'update'])->name('consent.update');
        Route::post('consent/{consent_text}/approve', [ConsentTextController::class, 'approve'])->name('consent.approve');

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

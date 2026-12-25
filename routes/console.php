<?php

use App\Services\Mothers\HealthRecordService;
use App\Services\Mothers\MotherAssignmentService;
use App\Services\ReferralService;
use App\Services\ReportExportService;
use App\Services\StaffDocumentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('staff-documents:check-expiry', function () {
    app(StaffDocumentService::class)->checkExpiry();
    $this->info('Staff document expiry check finished.');
})->purpose('Mark expired staff documents and send expiry alerts');

Schedule::command('staff-documents:check-expiry')
    ->dailyAt('01:30')
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Artisan::command('medications:complete-ended', function () {
    app(HealthRecordService::class)->completeEndedMedications();
    $this->info('Ended medications marked completed.');
})->purpose('Mark medications past their end date as completed');

Artisan::command('assignments:end-inactive', function () {
    app(MotherAssignmentService::class)->endInactiveOlderThanDays(30);
    $this->info('Inactive mother assignments ended.');
})->purpose('End midwife assignments 30 days after a mother becomes inactive');

Schedule::command('medications:complete-ended')
    ->dailyAt('02:00')
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('assignments:end-inactive')
    ->dailyAt('02:30')
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('schedule:refresh-statuses')
    ->dailyAt('00:10')
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('schedule:generate-pending')
    ->hourly()
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Artisan::command('referrals:check-overdue', function () {
    $count = app(ReferralService::class)->checkOverdue();
    $this->info('Overdue referral notices sent: '.$count);
})->purpose('Notify midwives and supervisors about overdue referrals');

Schedule::command('referrals:check-overdue')
    ->dailyAt('07:00')
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('sms:queue-reminders')
    ->dailyAt('06:00')
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('sms:queue-weekly-tips')
    ->dailyAt('06:15')
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('sms:dispatch')
    ->everyFiveMinutes()
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

Artisan::command('exports:expire', function () {
    $count = app(ReportExportService::class)->expire();
    $this->info('Expired report exports: '.$count);
})->purpose('Expire report export download links after 24 hours');

Schedule::command('exports:expire')
    ->hourly()
    ->timezone(config('app.display_timezone', 'Africa/Juba'))
    ->withoutOverlapping()
    ->onOneServer();

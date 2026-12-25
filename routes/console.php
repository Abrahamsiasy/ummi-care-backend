<?php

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

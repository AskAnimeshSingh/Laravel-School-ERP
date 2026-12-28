<?php

use App\Services\LateFeeService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('fees:apply-late-fees', function (LateFeeService $lateFees) {
    $this->info($lateFees->apply().' invoices updated.');
})->purpose('Add plan late fees to overdue invoices');

Schedule::command('fees:apply-late-fees')->dailyAt('01:00')->timezone('Asia/Kolkata');
Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()->withoutOverlapping();

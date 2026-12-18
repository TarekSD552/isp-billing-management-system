<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled ISP Automation Tasks
|--------------------------------------------------------------------------
| Idempotent, safe-retry, production-ready tasks for Rongdhonu.net.
*/

// Daily check for SaaS tenant subscription expiries and scheduled activations
Schedule::command('saas:check-expiries')
    ->dailyAt('00:01')
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

// Automated billing generation on 1st of every month at midnight (Asia/Dhaka)
Schedule::command('billing:generate-monthly')
    ->monthlyOn(1, '00:05')
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

// Daily check for overdue bills, expiry processing, and automated suspensions/restorations
Schedule::command('billing:check-overdue')
    ->dailyAt('01:00')
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

// Daily idempotent subscriber due and expiry notifications
Schedule::command('billing:send-reminders')
    ->dailyAt('09:00')
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

// Periodic router status sync (every 5 min for fast Offline → Online recovery)
Schedule::command('routers:sync')
    ->everyFiveMinutes()
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

// Periodic interface traffic metric collection
Schedule::command('network:collect-traffic')
    ->everyTenMinutes()
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

// Periodic persistent customer bandwidth usage delta collection (every 5 minutes)
Schedule::command('network:collect-customer-usage')
    ->everyFiveMinutes()
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

// Automated daily system database backup & retention cleanup
Schedule::command('system:backup --scheduled')
    ->dailyAt('02:00')
    ->timezone('Asia/Dhaka')
    ->withoutOverlapping()
    ->runInBackground();

<?php

use App\Models\OtpCode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automated daily MySQL backup at 02:30 AM IST (14-day retention)
Schedule::command('taploop:backup-db')
    ->dailyAt('02:30')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

// Daily cleanup of expired OTP codes older than 24 hours
Schedule::call(function () {
    OtpCode::where('expires_at', '<', now()->subDay())->delete();
})
    ->name('taploop-prune-expired-otps')
    ->dailyAt('03:00')
    ->timezone('Asia/Kolkata');

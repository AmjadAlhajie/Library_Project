<?php

use App\Jobs\NotificationJob;
use App\Models\Order;
use App\Notifications\SystemNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('library:send-return-reminders')->dailyAt('09:00');

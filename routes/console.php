<?php

use App\Models\PendingRegistration;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => PendingRegistration::where('created_at', '<', now()->subDay())->delete())->hourly();
Schedule::call(fn () => app(\App\Services\CampaignDelivery::class)->dispatchBatch())->everyMinute()->name('campaign-dispatch')->withoutOverlapping();
Schedule::command('tickets:retry-expired-civitas')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('tickets:retry-email')->everyMinute()->withoutOverlapping();
Schedule::command('queue:work database --queue=ticket-email,civitas-retry --stop-when-empty --tries=1 --timeout=90 --max-time=50')->everyMinute()->withoutOverlapping();

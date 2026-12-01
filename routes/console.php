<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Illuminate\Support\Facades\Schedule::call(fn () => app(\App\Services\CachePruner::class)->prune())->daily()->name('prune-cache');
Illuminate\Support\Facades\Schedule::command('push:dispatch')->everyMinute()->withoutOverlapping(5)->name('push-dispatch');

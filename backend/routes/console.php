<?php

use App\Domain\Pricing;
use App\Models\ResourcePool;
use App\Models\RoomType;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Keep the rolling priced horizon populated without resetting availability or bookings.
Artisan::command('stays:extend-calendar', function () {
    foreach (RoomType::query()->orderBy('id')->get() as $room) {
        DB::transaction(function () use ($room) {
            ResourcePool::query()->where('id', $room->resource_pool_id)->lockForUpdate()->first();
            $current = RoomType::query()->find($room->id);
            if ($current) {
                Pricing::extend($current);
            }
        });
    }
    $this->info('Rolling rate calendar tails extended; existing reservations retained.');
})->purpose('Refresh bounded rolling rate materialisation');
Schedule::command('stays:extend-calendar')->dailyAt('00:10')->timezone('Asia/Bangkok')->withoutOverlapping();

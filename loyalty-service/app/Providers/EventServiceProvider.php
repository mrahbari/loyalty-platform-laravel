<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        \App\Events\PointsAdded::class => [
            \App\Listeners\HandlePointsAdded::class,
            \App\Listeners\SendPointsAddedNotification::class,
        ],
        \App\Events\PointsDeducted::class => [
            \App\Listeners\HandlePointsDeducted::class,
            \App\Listeners\SendPointsDeductedNotification::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}
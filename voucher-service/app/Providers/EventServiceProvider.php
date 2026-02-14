<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        \App\Events\VoucherRedeemed::class => [
            \App\Listeners\AddPointsFromVoucher::class,
        ],
        \App\Events\VoucherCreated::class => [
            \App\Listeners\HandleVoucherCreated::class,
        ],
        \App\Events\VoucherExpired::class => [
            \App\Listeners\HandleVoucherExpired::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}
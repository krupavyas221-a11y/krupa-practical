<?php

namespace App\Providers;

use App\Events\TicketAssigned;
use App\Listeners\SendTicketAssignedNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Event::listen(TicketAssigned::class, SendTicketAssignedNotification::class);
    }
}

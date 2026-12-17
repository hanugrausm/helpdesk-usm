<?php

namespace App\Providers;

use App\Models\Ticket;
use App\Policies\TicketPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);
        foreach ([\App\Models\User::class=>'user', Ticket::class=>'ticket', \App\Models\Category::class=>'category'] as $class=>$kind) {
            $class::created(fn($model)=>\App\Services\AuditTrail::model($model,$kind,'created'));
            $class::updated(fn($model)=>\App\Services\AuditTrail::model($model,$kind,'updated'));
            $class::deleted(fn($model)=>\App\Services\AuditTrail::model($model,$kind,'deleted'));
        }
    }
}

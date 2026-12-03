<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // "Switch role": old / new values of every record changed while a division user works as a range
        foreach (['created', 'updated', 'deleted'] as $kind) {
            \Illuminate\Support\Facades\Event::listen("eloquent.$kind: *", function (string $event, array $models) use ($kind) {
                if (\App\Support\RoleSwitch::activeId()) {
                    foreach ($models as $model) {
                        \App\Support\RoleSwitch::logModel($kind, $model);
                    }
                }
            });
        }
    }
}

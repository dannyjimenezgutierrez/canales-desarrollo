<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(\App\Services\Audit\AuditLogger::class);
        $this->app->singleton(\App\Services\Audit\ModuleResolver::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        \App\Services\Audit\LegacyLogMirror::register();
        \App\Services\Audit\ModelAuditor::register();
        \App\Services\Audit\ModuleResolver::register();
    }
}

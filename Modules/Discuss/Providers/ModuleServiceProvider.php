<?php

namespace Modules\Discuss\Providers;

use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/options.php', 'discuss_options');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'discuss');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}

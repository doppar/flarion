<?php

namespace Doppar\Flarion;

use Phaseolies\Launchers\ServiceLauncher;
use Doppar\Flarion\ApiAuthenticate;

class FlarionLauncher extends ServiceLauncher
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(ApiAuthenticate::class, ApiAuthenticate::class);

        $this->mergeConfig(
            __DIR__ . '/config/flarion.php',
            'flarion'
        );
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function launch()
    {
        $this->loadRoutes(__DIR__ . '/routes/flarion.php');

        if ($this->app->runningInConsole()) {
            $this->loadMigrations(__DIR__ . '/database/migrations');
        }

        $this->publishes([
            __DIR__ . '/database/migrations' => schema_path('migrations'),
        ], 'migrations');

        $this->publishes([
            __DIR__ . '/config/flarion.php' => config_path('flarion.php'),
        ], 'config');
    }
}

<?php

namespace RainbowRiders\SecurityProbe;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use RainbowRiders\SecurityProbe\Console\SecurityProbeCommand;

class SecurityProbeServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/security-probe.php', 'security-probe');
    }

    public function boot()
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([SecurityProbeCommand::class]);

        $this->publishes([
            __DIR__.'/../config/security-probe.php' => config_path('security-probe.php'),
        ], 'security-probe-config');

        // Schedules itself, so the project only needs its usual schedule:run cron.
        $this->app->booted(function () {
            $token = config('security-probe.token');
            if (! config('security-probe.url') || ! $token) {
                return;
            }

            $this->app->make(Schedule::class)
                ->command('security:probe')
                ->dailyAt(config('security-probe.time') ?: $this->spreadTime($token))
                ->runInBackground();
        });
    }

    /**
     * Stable time between 03:00 and 04:59, so all projects do not post at the same minute.
     */
    private function spreadTime($token)
    {
        $minutes = crc32($token) % 120;

        return sprintf('%02d:%02d', 3 + intdiv($minutes, 60), $minutes % 60);
    }
}

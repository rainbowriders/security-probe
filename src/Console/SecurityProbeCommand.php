<?php

namespace RainbowRiders\SecurityProbe\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RainbowRiders\SecurityProbe\LogSummary;

/**
 * Sends ONLY version numbers, config flags, package names/versions and a count of log
 * errors with the most frequent messages (shortened, e-mails and tokens removed). No
 * secrets, no .env values, no data from the database. Check with: php artisan security:probe --dry-run
 *
 * Works on Laravel 7+ and PHP 7.2+ on purpose: the oldest projects need it most.
 */
class SecurityProbeCommand extends Command
{
    protected $signature = 'security:probe {--dry-run : Print the report instead of sending it}';

    protected $description = 'Send versions and security-relevant config to the Rainbow Riders security scanner';

    public function handle()
    {
        $installed = $this->readInstalledJson();

        $report = [
            'type' => 'laravel',
            'versions' => array_filter(array_merge([
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
            ], $this->databaseVersion())),
            'laravel' => [
                'env' => app()->environment(),
                'debug' => (bool) config('app.debug'),
                'session_secure' => config('session.secure'),
                'session_http_only' => (bool) config('session.http_only'),
                'session_same_site' => config('session.same_site'),
                'config_cached' => app()->configurationIsCached(),
                'dev_packages' => $installed['dev'],
            ],
            'php' => [
                'display_errors' => (string) ini_get('display_errors'),
                'expose_php' => (string) ini_get('expose_php'),
            ],
            'packages' => $installed['packages'],
        ];

        if ($logs = $this->logSummary()) {
            $report['logs'] = $logs;
        }

        if ($this->option('dry-run')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return 0;
        }

        $url = config('security-probe.url');
        $token = config('security-probe.token');
        if (! $url || ! $token) {
            $this->error('SECURITY_PROBE_URL / SECURITY_PROBE_TOKEN are not set (run php artisan config:cache after changing .env)');

            return 1;
        }

        Http::withToken($token)->acceptJson()->timeout(20)->post($url, $report)->throw();
        $this->info('Probe report sent.');

        return 0;
    }

    private function logSummary()
    {
        if (! config('security-probe.logs', true)) {
            return null;
        }

        try {
            return (new LogSummary(storage_path('logs'), (bool) config('security-probe.log_messages', true)))->summarize();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function databaseVersion()
    {
        try {
            $version = (string) DB::selectOne('select version() as v')->v;
        } catch (\Throwable $e) {
            return [];
        }

        // e.g. "10.11.6-MariaDB-0+deb12u1" or "8.0.36-0ubuntu0.22.04.1"
        if (! preg_match('/^\d+\.\d+(\.\d+)?/', $version, $m)) {
            return [];
        }

        return [stripos($version, 'mariadb') !== false ? 'mariadb' : 'mysql' => $m[0]];
    }

    /**
     * vendor/composer/installed.json is what is really deployed. Format differs
     * between Composer 1 (a list) and Composer 2 ({"packages": [...], "dev-package-names": [...]}).
     */
    private function readInstalledJson()
    {
        $file = base_path('vendor/composer/installed.json');
        $data = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        $list = isset($data['packages']) ? $data['packages'] : (is_array($data) ? $data : []);
        $dev = isset($data['dev-package-names']) ? $data['dev-package-names'] : [];

        $packages = [];
        foreach ($list as $package) {
            if (isset($package['name'], $package['version']) && ! in_array($package['name'], $dev, true)) {
                $packages[] = ['name' => $package['name'], 'version' => $package['version']];
            }
        }

        return ['packages' => $packages, 'dev' => array_values($dev)];
    }
}

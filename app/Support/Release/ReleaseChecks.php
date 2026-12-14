<?php

namespace App\Support\Release;

use App\Models\User;
use App\Support\Assessments\LegacyAssessmentBackfill;
use App\Support\Memberships\LegacyBackfill;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Read-only release preflight (MVP 17, C85, R58), used by `php artisan release:check`.
 * Never changes data and never returns secret values.
 */
class ReleaseChecks
{
    public const OK = 'ok';
    public const WARN = 'warn';
    public const FAIL = 'fail';

    public const EXTENSIONS = ['ctype', 'dom', 'fileinfo', 'filter', 'mbstring', 'openssl', 'pdo', 'tokenizer', 'xml'];

    /**
     * Compiled theme files (git-ignored, built with `npm run prod` and uploaded). The layout loads
     * scripts through `mix()`, which fails every page when mix-manifest.json is missing.
     */
    public const ASSETS = [
        'mix-manifest.json',
        'assets/vendor/css/core.css',
        'assets/vendor/css/theme-default.css',
        'assets/vendor/js/helpers.js',
        'assets/vendor/js/menu.js',
        'assets/js/config.js',
        'assets/js/main.js',
        'assets/vendor/libs/apex-charts/apexcharts.js',
    ];

    public const LOGO = 'assets/img/avatars/logo.jpg';

    /** @var list<array{check: string, status: string, detail: string}> */
    private array $results = [];

    /** @return list<array{check: string, status: string, detail: string}> */
    public function run(): array
    {
        $this->results = [];

        $this->php();
        $this->environment();
        $databaseOk = $this->database();
        if ($databaseOk) {
            $this->migrations();
            $this->permissions();
            $this->backfills();
        }
        $this->filesystem();
        $this->cache();
        $this->assets();
        $this->mail();

        return $this->results;
    }

    public static function failed(array $results): bool
    {
        return collect($results)->contains('status', self::FAIL);
    }

    private function add(string $check, string $status, string $detail): void
    {
        $this->results[] = ['check' => $check, 'status' => $status, 'detail' => $detail];
    }

    private function php(): void
    {
        $this->add('PHP version', version_compare(PHP_VERSION, '8.2.0', '>=') ? self::OK : self::FAIL, PHP_VERSION . ' (8.2+ required)');

        $required = self::EXTENSIONS;
        $driver = config('database.connections.' . config('database.default') . '.driver');
        if ($driver) {
            $required[] = 'pdo_' . $driver;
        }
        $missing = array_values(array_filter($required, fn ($e) => ! extension_loaded($e)));
        $this->add('PHP extensions', $missing === [] ? self::OK : self::FAIL, $missing === [] ? 'all required loaded' : 'missing: ' . implode(', ', $missing));
        $this->add('PHP gd extension', extension_loaded('gd') ? self::OK : self::WARN, extension_loaded('gd') ? 'loaded' : 'missing: images in PDFs will not render');
    }

    private function environment(): void
    {
        $env = (string) config('app.env');
        $this->add('APP_ENV', in_array($env, ['production', 'staging'], true) ? self::OK : self::WARN, $env);
        $this->add('APP_KEY', config('app.key') ? self::OK : self::FAIL, config('app.key') ? 'set' : 'not set: run php artisan key:generate');

        $debug = (bool) config('app.debug');
        $this->add('APP_DEBUG', ! $debug ? self::OK : ($env === 'production' ? self::FAIL : self::WARN), $debug ? 'on' : 'off');

        $url = (string) config('app.url');
        $this->add('APP_URL', Str::startsWith($url, 'https://') ? self::OK : self::WARN, Str::startsWith($url, 'https://') ? 'https' : 'not https');

        if ($env === 'production') {
            $cached = app()->configurationIsCached();
            $this->add('Config cache', $cached ? self::OK : self::WARN, $cached ? 'cached' : 'not cached: deploy.sh runs config:cache');
        }
    }

    private function database(): bool
    {
        try {
            DB::connection()->getPdo();
            $this->add('Database', self::OK, 'connected (' . config('database.default') . ')');

            return true;
        } catch (\Throwable) {
            $this->add('Database', self::FAIL, 'cannot connect: check DB_* in .env');

            return false;
        }
    }

    private function migrations(): void
    {
        $migrator = app('migrator');
        if (! $migrator->repositoryExists()) {
            $this->add('Migrations', self::FAIL, 'not installed: run php artisan migrate --force');

            return;
        }
        $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
        $pending = array_diff($files, $migrator->getRepository()->getRan());
        $this->add('Migrations', $pending === [] ? self::OK : self::FAIL, $pending === [] ? 'all ' . count($files) . ' ran' : count($pending) . ' pending: run php artisan migrate --force');
    }

    private function permissions(): void
    {
        try {
            $missing = array_diff(PermissionSeeder::PERMISSIONS, Permission::pluck('name')->all());
            $adminRole = Role::where('name', 'Admin')->exists();
        } catch (\Throwable) {
            $this->add('Permissions', self::FAIL, 'permission tables unreadable');

            return;
        }
        $this->add('Permissions', $missing === [] && $adminRole ? self::OK : self::FAIL,
            $missing === [] && $adminRole ? 'all synced, Admin role present' : 'run php artisan db:seed --class=PermissionSeeder --force');

        $admins = $adminRole ? User::role('Admin')->where('is_active', true)->count() : 0;
        $this->add('Active admin', $admins > 0 ? self::OK : self::FAIL, $admins > 0 ? $admins . ' active admin user(s)' : 'none: set ADMIN_* and run php artisan db:seed --force');
    }

    private function backfills(): void
    {
        try {
            $payments = app(LegacyBackfill::class)->analyse()['eligible']->count();
            $this->add('Membership backfill', $payments === 0 ? self::OK : self::WARN,
                $payments === 0 ? 'no payments left to link' : $payments . ' payment(s) to link: php artisan memberships:backfill-legacy');

            $report = app(LegacyAssessmentBackfill::class)->analyse();
            $rows = $report['clients']['to_create'] + $report['reports']['to_create'];
            $this->add('Assessment backfill', $rows === 0 ? self::OK : self::WARN,
                $rows === 0 ? 'no legacy measurements left to copy' : $rows . ' assessment(s) to create: php artisan assessments:backfill-legacy');
        } catch (\Throwable) {
            $this->add('Backfills', self::WARN, 'could not analyse (run migrations first)');
        }
    }

    private function filesystem(): void
    {
        foreach (['storage' => storage_path(), 'bootstrap/cache' => base_path('bootstrap/cache')] as $label => $path) {
            $this->add("Writable $label", is_writable($path) ? self::OK : self::FAIL, is_writable($path) ? 'writable' : 'not writable: chmod -R 775 ' . $label);
        }
    }

    private function cache(): void
    {
        $key = 'release-check-' . Str::random(8);
        try {
            Cache::put($key, 'ok', 60);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);
        } catch (\Throwable) {
            $ok = false;
        }
        $this->add('Cache', $ok ? self::OK : self::FAIL, ($ok ? 'working' : 'not working') . ' (' . config('cache.default') . ')');
    }

    private function assets(): void
    {
        $missing = array_values(array_filter(self::ASSETS, fn ($f) => ! is_file(public_path($f))));
        $this->add('Theme assets', $missing === [] ? self::OK : self::FAIL, $missing === [] ? 'compiled files present' : 'missing ' . implode(', ', $missing) . ': npm run prod and upload');

        // Exact-case check: Linux hosting is case-sensitive.
        $dir = dirname(public_path(self::LOGO));
        $present = is_dir($dir) && in_array(basename(self::LOGO), scandir($dir), true);
        $this->add('Logo', $present ? self::OK : self::FAIL, $present ? self::LOGO : self::LOGO . ' missing (check the file name case)');
    }

    private function mail(): void
    {
        if (config('app.env') === 'local') {
            return;
        }
        $mailer = (string) config('mail.default');
        $host = config("mail.mailers.$mailer.host");
        $from = config('mail.from.address');
        $ok = $mailer === 'smtp' && $host && $from;
        $this->add('Mail', $ok ? self::OK : self::WARN, $ok ? 'smtp, host and from address set' : "mailer $mailer" . ($mailer === 'smtp' ? ', host or from address missing' : ': client emails will not be delivered'));
    }
}

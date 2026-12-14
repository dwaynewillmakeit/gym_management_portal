<?php

namespace Tests\Feature\Release;

use App\Models\PaymentRecord;
use App\Support\Release\ReleaseChecks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** MVP 17 release preflight (C85, R58). */
class ReleaseCheckTest extends TestCase
{
    use RefreshDatabase;

    private function checkStatus(string $check): ?string
    {
        return collect(app(ReleaseChecks::class)->run())->firstWhere('check', $check)['status'] ?? null;
    }

    public function test_reports_every_check_without_secret_values(): void
    {
        config(['app.key' => 'base64:' . base64_encode(str_repeat('k', 32)), 'database.connections.sqlite.password' => 'db-secret-value']);
        $this->adminUser();

        $results = app(ReleaseChecks::class)->run();
        $checks = array_column($results, 'check');

        foreach (['PHP version', 'PHP extensions', 'APP_KEY', 'APP_DEBUG', 'Database', 'Migrations', 'Permissions', 'Active admin',
                     'Membership backfill', 'Assessment backfill', 'Writable storage', 'Cache', 'Theme assets', 'Logo'] as $expected) {
            $this->assertContains($expected, $checks);
        }

        $this->assertSame(ReleaseChecks::OK, $this->checkStatus('Database'));
        $this->assertSame(ReleaseChecks::OK, $this->checkStatus('Migrations'));
        $this->assertSame(ReleaseChecks::OK, $this->checkStatus('APP_KEY'));
        $json = json_encode($results);
        $this->assertStringNotContainsString(config('app.key'), $json);
        $this->assertStringNotContainsString('db-secret-value', $json);
    }

    public function test_missing_permissions_or_admin_fail(): void
    {
        $this->assertSame(ReleaseChecks::FAIL, $this->checkStatus('Permissions'));
        $this->assertSame(ReleaseChecks::FAIL, $this->checkStatus('Active admin'));

        $admin = $this->adminUser();
        $this->assertSame(ReleaseChecks::OK, $this->checkStatus('Permissions'));
        $this->assertSame(ReleaseChecks::OK, $this->checkStatus('Active admin'));

        $admin->forceFill(['is_active' => false])->save();
        $this->assertSame(ReleaseChecks::FAIL, $this->checkStatus('Active admin'));
    }

    public function test_debug_mode_fails_in_production_and_the_command_exits_with_an_error(): void
    {
        $this->adminUser();
        config(['app.env' => 'production', 'app.debug' => true]);

        $this->assertSame(ReleaseChecks::FAIL, $this->checkStatus('APP_DEBUG'));
        $this->artisan('release:check')->assertExitCode(1);

        config(['app.env' => 'staging']);
        $this->assertSame(ReleaseChecks::WARN, $this->checkStatus('APP_DEBUG'));
    }

    public function test_unlinked_payments_are_reported_as_a_backfill_warning(): void
    {
        $this->assertSame(ReleaseChecks::OK, $this->checkStatus('Membership backfill'));

        PaymentRecord::factory()->create(['membership_id' => null]);

        $this->assertSame(ReleaseChecks::WARN, $this->checkStatus('Membership backfill'));
    }

    public function test_the_logo_file_name_matches_the_views_exactly(): void
    {
        $this->assertContains('logo.jpg', scandir(public_path('assets/img/avatars')));
        $this->assertNotContains('logo.JPG', scandir(public_path('assets/img/avatars')));
        $this->assertSame(ReleaseChecks::OK, $this->checkStatus('Logo'));
    }

    public function test_the_mix_manifest_is_a_required_asset_while_the_layout_uses_mix(): void
    {
        $scripts = file_get_contents(resource_path('views/layouts/sections/scripts.blade.php'));

        $this->assertStringContainsString('mix(', $scripts);
        $this->assertContains('mix-manifest.json', ReleaseChecks::ASSETS);
    }
}

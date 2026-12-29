<?php

namespace Tests\Feature;

use App\Services\Operations\InstallPreflight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InstallPreflightTest extends TestCase
{
    use RefreshDatabase;

    public function test_preflight_reports_safe_actionable_checks_without_exposing_secrets(): void
    {
        config([
            'app.debug' => false,
            'app.url' => 'https://platform.example.test',
            'mail.default' => 'smtp',
            'mail.from.address' => 'no-reply@example.test',
            'mail.mailers.smtp.host' => 'smtp.example.test',
            'platform.install_lock_path' => storage_path('framework/testing/install-'.Str::random(8).'.lock'),
        ]);

        $checks = app(InstallPreflight::class)->checks();

        $this->assertArrayHasKey('php_version', $checks);
        $this->assertArrayHasKey('php_extensions', $checks);
        $this->assertArrayHasKey('database_connection', $checks);
        $this->assertArrayHasKey('mail_transport', $checks);
        $this->assertArrayHasKey('public_directory_separation', $checks);
        $this->assertArrayHasKey('installation_lock', $checks);
        $this->assertTrue($checks['application_key']['ok']);
        $this->assertTrue($checks['database_connection']['ok']);
        $this->assertTrue($checks['mail_transport']['ok']);

        $output = json_encode($checks);
        $this->assertStringNotContainsString((string) config('app.key'), $output);
        $this->assertStringNotContainsString((string) config('database.connections.sqlite.database'), $output);
    }

    public function test_preflight_rejects_debug_mode_and_placeholder_mail_configuration(): void
    {
        config([
            'app.debug' => true,
            'app.url' => 'http://localhost',
            'mail.default' => 'log',
            'mail.from.address' => 'no-reply@example.invalid',
            'platform.install_lock_path' => storage_path('framework/testing/install-'.Str::random(8).'.lock'),
        ]);

        $checks = app(InstallPreflight::class)->checks();

        $this->assertFalse($checks['debug_disabled']['ok']);
        $this->assertFalse($checks['https_app_url']['ok']);
        $this->assertFalse($checks['mail_transport']['ok']);
    }
}

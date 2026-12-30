<?php

namespace Tests\Feature;

use App\Enums\LicenseStatus;
use App\Models\LicenseActivation;
use App\Services\Licensing\LicenseActivationService;
use App\Services\Licensing\LicenseIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LicenseActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_activation_stores_only_hashes_and_issues_a_secret(): void
    {
        $this->configureTestKeypair();
        $issued = $this->issueLicense(2);
        $fingerprint = Str::random(48);

        $result = app(LicenseActivationService::class)->activate(
            $issued->rawLicenseKey,
            $fingerprint,
            'Customer production server',
        );

        $this->assertSame('active', $result['status']);
        $this->assertSame(64, strlen($result['activation_token']));
        $this->assertDatabaseHas('license_activations', [
            'activation_id' => $result['activation_id'],
            'installation_fingerprint_hash' => hash('sha256', $fingerprint),
            'activation_secret_hash' => hash('sha256', $result['activation_token']),
            'status' => 'active',
        ]);
        $this->assertDatabaseMissing('license_activations', [
            'activation_secret_hash' => $result['activation_token'],
        ]);
    }

    public function test_repeated_activation_keeps_one_record_and_rotates_the_secret(): void
    {
        $this->configureTestKeypair();
        $issued = $this->issueLicense(1);
        $fingerprint = Str::random(48);
        $service = app(LicenseActivationService::class);

        $first = $service->activate($issued->rawLicenseKey, $fingerprint);
        $second = $service->activate($issued->rawLicenseKey, $fingerprint);

        $this->assertSame($first['activation_id'], $second['activation_id']);
        $this->assertNotSame($first['activation_token'], $second['activation_token']);
        $this->assertSame(1, LicenseActivation::query()->count());
        $this->assertFalse($service->heartbeat($first['activation_id'], $first['activation_token']));
        $this->assertTrue($service->heartbeat($second['activation_id'], $second['activation_token']));
    }

    public function test_installation_limit_is_enforced_and_deactivation_releases_capacity(): void
    {
        $this->configureTestKeypair();
        $issued = $this->issueLicense(1);
        $service = app(LicenseActivationService::class);
        $first = $service->activate($issued->rawLicenseKey, Str::random(48));

        try {
            $service->activate($issued->rawLicenseKey, Str::random(48));
            $this->fail('Expected installation limit validation to fail.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertDatabaseCount('license_activations', 1);
        }

        $this->assertTrue($service->deactivate($first['activation_id'], $first['activation_token']));
        $second = $service->activate($issued->rawLicenseKey, Str::random(48));
        $this->assertSame('active', $second['status']);
    }

    public function test_expired_license_cannot_be_activated(): void
    {
        $this->configureTestKeypair();
        $expired = $this->issueLicense(1, now()->subDay()->toDateTimeString());

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(LicenseActivationService::class)->activate($expired->rawLicenseKey, Str::random(48));
    }

    public function test_suspended_and_revoked_licenses_cannot_be_activated(): void
    {
        $this->configureTestKeypair();

        foreach ([LicenseStatus::Suspended, LicenseStatus::Revoked] as $status) {
            $issued = $this->issueLicense(1);
            $issued->license->update(['status' => $status]);

            try {
                app(LicenseActivationService::class)->activate($issued->rawLicenseKey, Str::random(48));
                $this->fail('A non-active license must not be activated.');
            } catch (\Illuminate\Validation\ValidationException) {
                $this->assertDatabaseCount('license_activations', 0);
            }
        }
    }

    public function test_invalid_activation_secret_cannot_heartbeat_or_deactivate(): void
    {
        $this->configureTestKeypair();
        $issued = $this->issueLicense(1);
        $activation = app(LicenseActivationService::class)->activate($issued->rawLicenseKey, Str::random(48));
        $service = app(LicenseActivationService::class);

        $this->assertFalse($service->heartbeat($activation['activation_id'], Str::random(64)));
        $this->assertFalse($service->deactivate($activation['activation_id'], Str::random(64)));
        $this->assertTrue($service->heartbeat($activation['activation_id'], $activation['activation_token']));
    }

    public function test_public_activation_api_returns_no_license_key_and_supports_deactivation(): void
    {
        $this->configureTestKeypair();
        $issued = $this->issueLicense(1);
        $fingerprint = Str::random(48);

        $response = $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $issued->rawLicenseKey,
            'installation_fingerprint' => $fingerprint,
            'installation_name' => 'Hosted install',
        ])->assertCreated()->assertJsonStructure([
            'license_id',
            'activation_id',
            'activation_token',
            'activation_receipt' => ['payload' => ['document_type', 'license_id', 'activation_id', 'offline_valid_until', 'key_id'], 'signature'],
            'status',
            'activated_at',
        ])->assertJsonMissing(['license_key']);

        $this->postJson('/api/v1/licenses/deactivate', [
            'activation_id' => $response->json('activation_id'),
            'activation_token' => $response->json('activation_token'),
        ])->assertOk()->assertJson(['status' => 'deactivated']);
    }

    private function issueLicense(int $maxInstallations, ?string $expiresAt = null): \App\Data\Licensing\IssuedLicense
    {
        return app(LicenseIssuer::class)->issue([
            'customer_name' => 'Example Customer',
            'customer_email' => 'licenses@example.test',
            'plan_code' => 'standard',
            'starts_at' => now()->subDays(2)->toDateTimeString(),
            'expires_at' => $expiresAt,
            'max_installations' => $maxInstallations,
            'features' => ['catalogue', 'orders'],
        ]);
    }

    private function configureTestKeypair(): void
    {
        $directory = storage_path('framework/testing/activation-keys-'.Str::random(8));
        mkdir($directory, 0700, true);
        $keyPair = sodium_crypto_sign_keypair();

        file_put_contents($directory.'/signing.key', base64_encode(sodium_crypto_sign_secretkey($keyPair)));
        file_put_contents($directory.'/verification.json', json_encode([
            'test-key' => base64_encode(sodium_crypto_sign_publickey($keyPair)),
        ]));

        config([
            'licensing.active_key_id' => 'test-key',
            'licensing.signing_secret_key_path' => $directory.'/signing.key',
            'licensing.verification_keys_path' => $directory.'/verification.json',
        ]);
    }
}

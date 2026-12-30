<?php

namespace Tests\Feature;

use App\Services\Licensing\LicenseIssuer;
use App\Services\Licensing\LicenseSigner;
use App\Services\Licensing\LicenseVerifier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfflineLicensingTest extends TestCase
{
    use RefreshDatabase;

    public function test_issued_license_is_signed_offline_and_raw_key_is_not_persisted(): void
    {
        $this->configureTestKeypair();
        $actor = User::factory()->create();

        $issued = app(LicenseIssuer::class)->issue([
            'customer_name' => 'Example Customer',
            'customer_email' => 'licenses@example.test',
            'plan_code' => 'standard',
            'starts_at' => now()->subMinute()->toDateTimeString(),
            'expires_at' => now()->addYear()->toDateTimeString(),
            'max_installations' => 3,
            'features' => ['catalogue', 'orders', 'reports'],
        ], $actor);

        $this->assertTrue(app(LicenseVerifier::class)->verifyOffline($issued->offlineDocument));
        $this->assertDatabaseHas('software_licenses', [
            'license_id' => $issued->license->license_id,
            'license_key_hash' => hash('sha256', strtoupper($issued->rawLicenseKey)),
            'key_prefix' => substr($issued->rawLicenseKey, 0, 9),
        ]);
        $this->assertStringNotContainsString($issued->rawLicenseKey, json_encode($issued->license->getAttributes()));
        $this->assertArrayNotHasKey('private_key', $issued->offlineDocument);
        $this->assertSame(3, $issued->license->max_installations);
    }

    public function test_altered_payload_and_invalid_signature_are_rejected(): void
    {
        $this->configureTestKeypair();

        $issued = app(LicenseIssuer::class)->issue([
            'customer_name' => 'Example Customer',
            'customer_email' => 'licenses@example.test',
            'plan_code' => 'standard',
            'starts_at' => now()->subMinute()->toDateTimeString(),
            'expires_at' => null,
            'max_installations' => null,
            'features' => ['catalogue'],
        ]);

        $tampered = $issued->offlineDocument;
        $tampered['payload']['plan_code'] = 'enterprise';
        $this->assertFalse(app(LicenseVerifier::class)->verifyOffline($tampered));

        $invalidSignature = $issued->offlineDocument;
        $invalidSignature['signature'] = base64_encode(random_bytes(SODIUM_CRYPTO_SIGN_BYTES));
        $this->assertFalse(app(LicenseVerifier::class)->verifyOffline($invalidSignature));
    }

    public function test_expired_and_not_yet_valid_signed_documents_are_rejected(): void
    {
        $this->configureTestKeypair();
        $signer = app(LicenseSigner::class);
        $verifier = app(LicenseVerifier::class);

        $expired = [
            'license_id' => (string) Str::ulid(),
            'plan_code' => 'standard',
            'features' => [],
            'starts_at' => now()->subDays(3)->toIso8601String(),
            'expires_at' => now()->subDay()->toIso8601String(),
            'key_id' => 'test-key',
        ];
        $expiredDocument = ['payload' => $expired, 'signature' => $signer->sign($expired)];
        $this->assertFalse($verifier->verifyOffline($expiredDocument));

        $future = [
            'license_id' => (string) Str::ulid(),
            'plan_code' => 'standard',
            'features' => [],
            'starts_at' => now()->addDay()->toIso8601String(),
            'expires_at' => null,
            'key_id' => 'test-key',
        ];
        $futureDocument = ['payload' => $future, 'signature' => $signer->sign($future)];
        $this->assertFalse($verifier->verifyOffline($futureDocument));
    }

    public function test_unknown_key_id_is_rejected(): void
    {
        $this->configureTestKeypair();
        $signer = app(LicenseSigner::class);
        $payload = [
            'license_id' => (string) Str::ulid(),
            'plan_code' => 'standard',
            'features' => [],
            'starts_at' => now()->subMinute()->toIso8601String(),
            'expires_at' => null,
            'key_id' => 'missing-key',
        ];

        $document = ['payload' => $payload, 'signature' => $signer->sign($payload)];

        $this->assertFalse(app(LicenseVerifier::class)->verifyOffline($document));
    }

    public function test_keypair_command_keeps_private_key_out_of_command_output(): void
    {
        $directory = storage_path('framework/testing/license-command-'.Str::random(8));
        $privatePath = $directory.'/signing.key';
        $publicPath = $directory.'/verification.json';

        config([
            'licensing.active_key_id' => 'command-test-key',
            'licensing.signing_secret_key_path' => $privatePath,
            'licensing.verification_keys_path' => $publicPath,
        ]);

        $this->artisan('platform:license:keypair')->assertExitCode(0);
        $privateKey = (string) file_get_contents($privatePath);
        $this->assertStringNotContainsString($privateKey, Artisan::output());

        $this->assertFileExists($privatePath);
        $this->assertFileExists($publicPath);
        $this->assertSame(0600, fileperms($privatePath) & 0777);
        $keyring = json_decode((string) file_get_contents($publicPath), true);
        $this->assertArrayHasKey('command-test-key', $keyring);
        $this->assertSame(SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES, strlen(base64_decode($keyring['command-test-key'], true)));
    }

    public function test_activation_receipt_requires_configured_grace_and_fresh_signed_revocation_snapshot(): void
    {
        $this->configureTestKeypair();
        $issued = app(LicenseIssuer::class)->issue([
            'customer_name' => 'Example Customer',
            'customer_email' => 'licenses@example.test',
            'plan_code' => 'standard',
            'starts_at' => now()->subMinute()->toDateTimeString(),
            'expires_at' => null,
            'max_installations' => 1,
            'features' => ['catalogue'],
        ]);

        config([
            'licensing.offline_grace_hours' => 24,
            'licensing.revocation_snapshot_ttl_hours' => 12,
        ]);

        $documents = app(\App\Services\Licensing\LicenseOfflineDocumentService::class);
        $receipt = $documents->activationReceipt($issued->license, (string) Str::ulid(), \Carbon\CarbonImmutable::now());
        $snapshot = $documents->createRevocationSnapshot([]);

        $this->assertTrue($documents->verifyActivationReceipt($receipt, $snapshot));

        $tampered = $receipt;
        $tampered['payload']['plan_code'] = 'tampered';
        $this->assertFalse($documents->verifyActivationReceipt($tampered, $snapshot));

        $revoked = $documents->createRevocationSnapshot([$issued->license->license_id]);
        $this->assertFalse($documents->verifyActivationReceipt($receipt, $revoked));

        $expiredSnapshot = $snapshot;
        $expiredSnapshot['payload']['valid_until'] = now()->subMinute()->toIso8601String();
        $expiredSnapshot['signature'] = app(\App\Services\Licensing\LicenseSigner::class)->sign($expiredSnapshot['payload']);
        $this->assertFalse($documents->verifyActivationReceipt($receipt, $expiredSnapshot));
    }

    public function test_offline_receipt_is_not_accepted_when_grace_policy_is_unset(): void
    {
        $this->configureTestKeypair();
        config([
            'licensing.offline_grace_hours' => null,
            'licensing.revocation_snapshot_ttl_hours' => 12,
        ]);

        $issued = app(LicenseIssuer::class)->issue([
            'customer_name' => 'Example Customer',
            'customer_email' => 'licenses@example.test',
            'plan_code' => 'standard',
            'starts_at' => now()->subMinute()->toDateTimeString(),
            'expires_at' => null,
            'max_installations' => null,
            'features' => [],
        ]);

        $documents = app(\App\Services\Licensing\LicenseOfflineDocumentService::class);
        $receipt = $documents->activationReceipt($issued->license, (string) Str::ulid(), \Carbon\CarbonImmutable::now());
        $snapshot = $documents->createRevocationSnapshot([]);

        $this->assertNull($receipt['payload']['offline_valid_until']);
        $this->assertFalse($documents->verifyActivationReceipt($receipt, $snapshot));
    }

    private function configureTestKeypair(): void
    {
        $directory = storage_path('framework/testing/license-keys-'.Str::random(8));
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $keyPair = sodium_crypto_sign_keypair();
        $secretPath = $directory.'/signing.key';
        $publicPath = $directory.'/verification.json';

        file_put_contents($secretPath, base64_encode(sodium_crypto_sign_secretkey($keyPair)));
        file_put_contents($publicPath, json_encode([
            'test-key' => base64_encode(sodium_crypto_sign_publickey($keyPair)),
        ]));

        config([
            'licensing.active_key_id' => 'test-key',
            'licensing.signing_secret_key_path' => $secretPath,
            'licensing.verification_keys_path' => $publicPath,
        ]);
    }
}

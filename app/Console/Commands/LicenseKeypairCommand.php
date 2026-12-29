<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class LicenseKeypairCommand extends Command
{
    protected $signature = 'platform:license:keypair';

    protected $description = 'Generate protected Ed25519 license signing and verification keys';

    public function handle(): int
    {
        if (! extension_loaded('sodium')) {
            $this->error('The sodium PHP extension is required.');

            return self::FAILURE;
        }

        $privatePath = (string) config('licensing.signing_secret_key_path');
        $publicPath = (string) config('licensing.verification_keys_path');
        $keyId = (string) config('licensing.active_key_id');

        if (is_file($privatePath)) {
            $this->error('A signing key already exists. Use a documented key-rotation procedure instead of overwriting it.');

            return self::FAILURE;
        }

        $keyPair = sodium_crypto_sign_keypair();
        $secret = base64_encode(sodium_crypto_sign_secretkey($keyPair));
        $public = base64_encode(sodium_crypto_sign_publickey($keyPair));

        File::ensureDirectoryExists(dirname($privatePath), 0700, true);
        File::ensureDirectoryExists(dirname($publicPath), 0700, true);

        if (file_put_contents($privatePath, $secret, LOCK_EX) === false) {
            $this->error('Could not write the private key to protected storage.');

            return self::FAILURE;
        }
        @chmod($privatePath, 0600);

        $keyring = is_file($publicPath)
            ? json_decode((string) file_get_contents($publicPath), true)
            : [];

        if (! is_array($keyring)) {
            @unlink($privatePath);
            $this->error('The existing public-key registry is invalid.');

            return self::FAILURE;
        }

        if (isset($keyring[$keyId])) {
            @unlink($privatePath);
            $this->error('This key ID already exists in the verification registry. Choose a new key ID for rotation.');

            return self::FAILURE;
        }

        $keyring[$keyId] = $public;
        $written = file_put_contents($publicPath, json_encode($keyring, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

        if ($written === false) {
            @unlink($privatePath);
            $this->error('Could not write the public-key registry.');

            return self::FAILURE;
        }

        @chmod($publicPath, 0644);
        $this->info('Ed25519 license keypair created.');
        $this->line('Key ID: '.$keyId);
        $this->line('Private key stored outside the public web root at: '.$privatePath);
        $this->line('Verification key registry: '.$publicPath);
        $this->warn('Back up the private key securely. Never copy it to customer installations, source control or public storage.');

        return self::SUCCESS;
    }
}

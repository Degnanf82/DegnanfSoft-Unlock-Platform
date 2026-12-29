<?php

namespace App\Services\Licensing;

use RuntimeException;

class LicenseSigner
{
    public function sign(array $payload): string
    {
        if (! extension_loaded('sodium')) {
            throw new RuntimeException('The sodium PHP extension is required for license signing.');
        }

        $path = (string) config('licensing.signing_secret_key_path');
        $encoded = is_file($path) ? trim((string) file_get_contents($path)) : '';
        $secretKey = base64_decode($encoded, true);

        if ($secretKey === false || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException('The protected license signing key is missing or invalid.');
        }

        return base64_encode(sodium_crypto_sign_detached($this->canonicalJson($payload), $secretKey));
    }

    public function verify(array $payload, string $signature, string $keyId): bool
    {
        if (! extension_loaded('sodium')) {
            return false;
        }

        $path = (string) config('licensing.verification_keys_path');
        $keyring = is_file($path)
            ? json_decode((string) file_get_contents($path), true)
            : null;

        if (! is_array($keyring) || ! isset($keyring[$keyId]) || ! is_string($keyring[$keyId])) {
            return false;
        }

        $publicKey = base64_decode($keyring[$keyId], true);
        $signatureBytes = base64_decode($signature, true);

        if ($publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $signatureBytes === false || strlen($signatureBytes) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        return sodium_crypto_sign_verify_detached(
            $signatureBytes,
            $this->canonicalJson($payload),
            $publicKey,
        );
    }

    private function canonicalJson(array $payload): string
    {
        return json_encode(
            $this->sortRecursively($payload),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }

    private function sortRecursively(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->sortRecursively($item);
            }
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}

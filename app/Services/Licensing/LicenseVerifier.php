<?php

namespace App\Services\Licensing;

use Carbon\CarbonImmutable;

class LicenseVerifier
{
    public function __construct(private readonly LicenseSigner $signer)
    {
    }

    public function verifyOffline(array $document): bool
    {
        $payload = $document['payload'] ?? null;
        $signature = $document['signature'] ?? null;

        if (! is_array($payload) || ! is_string($signature)) {
            return false;
        }

        $keyId = $payload['key_id'] ?? null;

        if (! is_string($keyId) || ! $this->signer->verify($payload, $signature, $keyId)) {
            return false;
        }

        try {
            $startsAt = CarbonImmutable::parse($payload['starts_at'] ?? null);
            $expiresAt = isset($payload['expires_at']) ? CarbonImmutable::parse($payload['expires_at']) : null;
        } catch (\Throwable) {
            return false;
        }

        return $startsAt->lessThanOrEqualTo(now())
            && ($expiresAt === null || $expiresAt->isFuture());
    }
}

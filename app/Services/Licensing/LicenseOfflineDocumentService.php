<?php

namespace App\Services\Licensing;

use App\Models\SoftwareLicense;
use Carbon\CarbonImmutable;
use RuntimeException;

class LicenseOfflineDocumentService
{
    public function __construct(private readonly LicenseSigner $signer)
    {
    }

    public function activationReceipt(SoftwareLicense $license, string $activationId, CarbonImmutable $activatedAt): array
    {
        $graceHours = config('licensing.offline_grace_hours');
        $graceHours = is_numeric($graceHours) && (int) $graceHours > 0 ? (int) $graceHours : null;

        $offlineUntil = $graceHours === null ? null : $activatedAt->addHours($graceHours);
        if ($offlineUntil !== null && $license->expires_at !== null && $license->expires_at->lessThan($offlineUntil)) {
            $offlineUntil = $license->expires_at;
        }

        $payload = [
            'document_type' => 'activation_receipt',
            'license_id' => $license->license_id,
            'activation_id' => $activationId,
            'plan_code' => $license->plan_code,
            'features' => $license->features ?? [],
            'license_expires_at' => $license->expires_at?->toIso8601String(),
            'activated_at' => $activatedAt->toIso8601String(),
            'offline_valid_until' => $offlineUntil?->toIso8601String(),
            'key_id' => (string) config('licensing.active_key_id'),
        ];

        return ['payload' => $payload, 'signature' => $this->signer->sign($payload)];
    }

    public function verifyActivationReceipt(array $receipt, array $revocationSnapshot): bool
    {
        $payload = $receipt['payload'] ?? null;
        $snapshot = $revocationSnapshot['payload'] ?? null;
        $receiptSignature = $receipt['signature'] ?? null;
        $snapshotSignature = $revocationSnapshot['signature'] ?? null;

        if (! is_array($payload) || ! is_array($snapshot)
            || ! is_string($receiptSignature) || ! is_string($snapshotSignature)
            || ($payload['document_type'] ?? null) !== 'activation_receipt'
            || ! is_string($payload['license_id'] ?? null)
            || ! is_string($payload['activation_id'] ?? null)
            || ! is_string($payload['offline_valid_until'] ?? null)
            || ($snapshot['document_type'] ?? null) !== 'revocation_snapshot'
            || ! is_array($snapshot['revoked_license_ids'] ?? null)
            || ! is_string($snapshot['valid_until'] ?? null)
            || ! is_string($snapshot['generated_at'] ?? null)
            || ! is_string($snapshot['key_id'] ?? null)
            || ! array_is_list($snapshot['revoked_license_ids'])
            || count(array_filter($snapshot['revoked_license_ids'], 'is_string')) !== count($snapshot['revoked_license_ids'])) {
            return false;
        }

        try {
            if (! $this->signer->verify($payload, $receiptSignature, (string) ($payload['key_id'] ?? ''))
                || ! $this->signer->verify($snapshot, $snapshotSignature, $snapshot['key_id'])) {
                return false;
            }

            $receiptUntil = CarbonImmutable::parse($payload['offline_valid_until']);
            $snapshotUntil = CarbonImmutable::parse($snapshot['valid_until']);
            $activatedAt = CarbonImmutable::parse($payload['activated_at'] ?? '');
            $snapshotGeneratedAt = CarbonImmutable::parse($snapshot['generated_at']);
            $licenseExpiresAt = isset($payload['license_expires_at']) ? CarbonImmutable::parse($payload['license_expires_at']) : null;
        } catch (\Throwable) {
            return false;
        }

        if ($receiptUntil->isPast() || $snapshotUntil->isPast()
            || $snapshotGeneratedAt->lessThan($activatedAt)
            || ($licenseExpiresAt !== null && $licenseExpiresAt->isPast())
            || $receiptUntil->greaterThan($licenseExpiresAt ?? $receiptUntil)) {
            return false;
        }

        return ! in_array($payload['license_id'], $snapshot['revoked_license_ids'], true);
    }

    public function createRevocationSnapshot(iterable $revokedLicenseIds): array
    {
        $ttlHours = config('licensing.revocation_snapshot_ttl_hours');

        if (! is_numeric($ttlHours) || (int) $ttlHours < 1) {
            throw new RuntimeException('A positive revocation snapshot TTL must be configured before snapshots can be issued.');
        }

        $generatedAt = CarbonImmutable::now();
        $ids = array_values(array_unique(array_map('strval', is_array($revokedLicenseIds) ? $revokedLicenseIds : iterator_to_array($revokedLicenseIds))));
        sort($ids, SORT_STRING);

        $payload = [
            'document_type' => 'revocation_snapshot',
            'generated_at' => $generatedAt->toIso8601String(),
            'valid_until' => $generatedAt->addHours((int) $ttlHours)->toIso8601String(),
            'revoked_license_ids' => $ids,
            'key_id' => (string) config('licensing.active_key_id'),
        ];

        return ['payload' => $payload, 'signature' => $this->signer->sign($payload)];
    }
}

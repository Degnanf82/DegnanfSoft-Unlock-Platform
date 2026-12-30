<?php

namespace App\Services\Licensing;

use App\Models\AuditEvent;
use App\Models\LicenseActivation;
use App\Models\SoftwareLicense;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LicenseActivationService
{
    public function activate(string $licenseKey, string $installationFingerprint, ?string $installationName = null): array
    {
        $licenseKey = strtoupper(trim($licenseKey));
        $installationFingerprint = trim($installationFingerprint);

        if (! preg_match('/^[A-Z0-9-]{15,64}$/', $licenseKey)
            || strlen($installationFingerprint) < 32
            || strlen($installationFingerprint) > 128) {
            throw ValidationException::withMessages([
                'license' => 'The supplied license or installation identity is invalid.',
            ]);
        }

        return DB::transaction(function () use ($licenseKey, $installationFingerprint, $installationName): array {
            $license = SoftwareLicense::query()
                ->where('license_key_hash', hash('sha256', $licenseKey))
                ->lockForUpdate()
                ->first();

            if (! $license || ! $license->isCurrentlyValid()) {
                throw ValidationException::withMessages([
                    'license' => 'The license could not be activated. Check its validity or contact support.',
                ]);
            }

            $fingerprintHash = hash('sha256', $installationFingerprint);
            $activation = LicenseActivation::query()
                ->where('software_license_id', $license->getKey())
                ->where('installation_fingerprint_hash', $fingerprintHash)
                ->lockForUpdate()
                ->first();

            $isAlreadyActive = $activation?->status === 'active';
            $activeCount = LicenseActivation::query()
                ->where('software_license_id', $license->getKey())
                ->where('status', 'active')
                ->count();

            if (! $isAlreadyActive
                && $license->max_installations !== null
                && $activeCount >= $license->max_installations) {
                throw ValidationException::withMessages([
                    'license' => 'The installation limit for this license has been reached.',
                ]);
            }

            // A repeated activation rotates the secret so a lost token can be replaced.
            $activationToken = Str::random(64);
            $now = now();

            if ($activation) {
                $activation->update([
                    'installation_name' => $installationName,
                    'activation_secret_hash' => hash('sha256', $activationToken),
                    'status' => 'active',
                    'activated_at' => $isAlreadyActive ? $activation->activated_at : $now,
                    'last_seen_at' => $now,
                    'deactivated_at' => null,
                ]);
            } else {
                $activation = LicenseActivation::query()->create([
                    'activation_id' => (string) Str::ulid(),
                    'software_license_id' => $license->getKey(),
                    'installation_fingerprint_hash' => $fingerprintHash,
                    'installation_name' => $installationName,
                    'activation_secret_hash' => hash('sha256', $activationToken),
                    'status' => 'active',
                    'activated_at' => $now,
                    'last_seen_at' => $now,
                ]);
            }

            AuditEvent::query()->create([
                'event_key' => $isAlreadyActive ? 'licensing.activation.renewed' : 'licensing.activation.created',
                'subject_type' => LicenseActivation::class,
                'subject_id' => $activation->getKey(),
                'metadata' => [
                    'license_id' => $license->license_id,
                    'activation_id' => $activation->activation_id,
                ],
                'occurred_at' => $now,
            ]);

            return [
                'license_id' => $license->license_id,
                'activation_id' => $activation->activation_id,
                'activation_token' => $activationToken,
                'activation_receipt' => app(LicenseOfflineDocumentService::class)->activationReceipt(
                    $license,
                    $activation->activation_id,
                    $activation->activated_at,
                ),
                'status' => 'active',
                'activated_at' => $activation->activated_at?->toIso8601String(),
            ];
        }, 3);
    }

    public function heartbeat(string $activationId, string $activationToken): bool
    {
        return DB::transaction(function () use ($activationId, $activationToken): bool {
            $activation = LicenseActivation::query()
                ->where('activation_id', $activationId)
                ->lockForUpdate()
                ->first();

            if (! $activation
                || $activation->status !== 'active'
                || ! hash_equals($activation->activation_secret_hash, hash('sha256', $activationToken))
                || ! $activation->license()->first()?->isCurrentlyValid()) {
                return false;
            }

            $activation->update(['last_seen_at' => now()]);

            return true;
        }, 3);
    }

    public function deactivate(string $activationId, string $activationToken): bool
    {
        return DB::transaction(function () use ($activationId, $activationToken): bool {
            $activation = LicenseActivation::query()
                ->where('activation_id', $activationId)
                ->lockForUpdate()
                ->first();

            if (! $activation
                || $activation->status !== 'active'
                || ! hash_equals($activation->activation_secret_hash, hash('sha256', $activationToken))) {
                return false;
            }

            $activation->update([
                'status' => 'deactivated',
                'deactivated_at' => now(),
            ]);

            AuditEvent::query()->create([
                'event_key' => 'licensing.activation.deactivated',
                'subject_type' => LicenseActivation::class,
                'subject_id' => $activation->getKey(),
                'metadata' => [
                    'license_id' => $activation->license()->value('license_id'),
                    'activation_id' => $activation->activation_id,
                ],
                'occurred_at' => now(),
            ]);

            return true;
        }, 3);
    }
}

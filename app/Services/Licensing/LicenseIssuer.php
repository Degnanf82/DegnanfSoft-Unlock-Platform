<?php

namespace App\Services\Licensing;

use App\Data\Licensing\IssuedLicense;
use App\Enums\LicenseStatus;
use App\Models\AuditEvent;
use App\Models\SoftwareLicense;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class LicenseIssuer
{
    public function __construct(private readonly LicenseSigner $signer)
    {
    }

    public function issue(array $input, ?User $actor = null): IssuedLicense
    {
        $validator = Validator::make($input, [
            'customer_name' => ['required', 'string', 'max:160'],
            'customer_email' => ['required', 'email', 'max:255'],
            'plan_code' => ['required', 'alpha_dash', 'max:80'],
            'starts_at' => ['required', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'max_installations' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'features' => ['required', 'array', 'max:100'],
            'features.*' => ['required', 'string', 'max:80', 'distinct'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $licenseId = (string) Str::ulid();
        $rawKey = 'DUS-'.Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5));
        $issuedAt = CarbonImmutable::now();
        $startsAt = CarbonImmutable::parse($data['starts_at']);
        $expiresAt = isset($data['expires_at']) ? CarbonImmutable::parse($data['expires_at']) : null;
        $features = array_values(array_unique($data['features']));
        sort($features, SORT_STRING);
        $keyId = (string) config('licensing.active_key_id');

        $payload = [
            'license_id' => $licenseId,
            'customer_name' => $data['customer_name'],
            'customer_email' => mb_strtolower($data['customer_email']),
            'plan_code' => $data['plan_code'],
            'features' => $features,
            'starts_at' => $startsAt->toIso8601String(),
            'expires_at' => $expiresAt?->toIso8601String(),
            'max_installations' => isset($data['max_installations']) ? (int) $data['max_installations'] : null,
            'issued_at' => $issuedAt->toIso8601String(),
            'key_id' => $keyId,
        ];

        $signature = $this->signer->sign($payload);

        $license = DB::transaction(function () use ($actor, $licenseId, $rawKey, $data, $startsAt, $expiresAt, $features, $payload, $signature, $keyId, $issuedAt): SoftwareLicense {
            $license = SoftwareLicense::query()->create([
                'license_id' => $licenseId,
                'license_key_hash' => hash('sha256', strtoupper($rawKey)),
                'key_prefix' => substr($rawKey, 0, 9),
                'customer_name' => $data['customer_name'],
                'customer_email' => mb_strtolower($data['customer_email']),
                'plan_code' => $data['plan_code'],
                'status' => LicenseStatus::Active,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'max_installations' => $data['max_installations'] ?? null,
                'features' => $features,
                'signed_payload' => $payload,
                'signature' => $signature,
                'key_id' => $keyId,
                'issued_at' => $issuedAt,
                'created_by' => $actor?->getKey(),
            ]);

            AuditEvent::query()->create([
                'event_key' => 'licensing.license.issued',
                'actor_type' => $actor ? $actor::class : null,
                'actor_id' => $actor?->getKey(),
                'subject_type' => SoftwareLicense::class,
                'subject_id' => $license->getKey(),
                'metadata' => [
                    'license_id' => $license->license_id,
                    'plan_code' => $license->plan_code,
                    'max_installations' => $license->max_installations,
                    'expires_at' => $license->expires_at?->toISOString(),
                ],
                'occurred_at' => now(),
            ]);

            return $license;
        });

        return new IssuedLicense($license, $rawKey, [
            'payload' => $payload,
            'signature' => $signature,
        ]);
    }
}

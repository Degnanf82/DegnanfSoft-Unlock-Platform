<?php

return [
    'active_key_id' => env('LICENSE_ACTIVE_KEY_ID', 'main-2026'),
    'signing_secret_key_path' => env(
        'LICENSE_SIGNING_SECRET_KEY_PATH',
        storage_path('app/private/licensing-signing.key'),
    ),
    'verification_keys_path' => env(
        'LICENSE_VERIFICATION_KEYS_PATH',
        storage_path('app/private/licensing-verification-keys.json'),
    ),
    // Null deliberately means offline grace is not enabled until the owner chooses a policy.
    'offline_grace_hours' => env('LICENSE_OFFLINE_GRACE_HOURS'),
    // Null deliberately prevents snapshots being treated as fresh without an explicit policy.
    'revocation_snapshot_ttl_hours' => env('LICENSE_REVOCATION_SNAPSHOT_TTL_HOURS'),
    'revocation_snapshot_path' => env(
        'LICENSE_REVOCATION_SNAPSHOT_PATH',
        storage_path('app/private/license-revocations.json'),
    ),
];

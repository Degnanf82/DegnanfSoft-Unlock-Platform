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
];

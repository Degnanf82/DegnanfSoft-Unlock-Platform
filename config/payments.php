<?php

return [
    'default' => env('PAYMENT_PROVIDER'),
    'providers' => [],
    'webhook_tolerance_seconds' => (int) env('PAYMENT_WEBHOOK_TOLERANCE_SECONDS', 300),
];

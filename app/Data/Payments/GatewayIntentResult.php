<?php

namespace App\Data\Payments;

final readonly class GatewayIntentResult
{
    public function __construct(
        public string $providerIntentId,
        public ?string $redirectUrl,
        public bool $requiresAction,
    ) {
    }
}

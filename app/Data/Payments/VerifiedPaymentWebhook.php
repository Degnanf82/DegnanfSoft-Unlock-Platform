<?php

namespace App\Data\Payments;

final readonly class VerifiedPaymentWebhook
{
    public function __construct(
        public string $provider,
        public string $eventId,
        public string $payloadSha256,
    ) {
    }
}

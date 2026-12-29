<?php

namespace App\Data\Payments;

final readonly class GatewayRefundResult
{
    public function __construct(
        public string $providerTransactionId,
        public string $status,
    ) {
    }
}

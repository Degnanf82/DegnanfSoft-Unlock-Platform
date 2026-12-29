<?php

namespace App\Contracts\Payments;

use App\Data\Payments\GatewayIntentResult;
use App\Data\Payments\GatewayRefundResult;
use App\Data\Payments\VerifiedPaymentWebhook;
use App\Models\PaymentIntent;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function createIntent(PaymentIntent $intent): GatewayIntentResult;

    /**
     * Implementations must verify provider signatures, timestamp and replay window
     * before returning a VerifiedPaymentWebhook.
     */
    public function verifyWebhook(Request $request): VerifiedPaymentWebhook;

    public function refund(
        PaymentTransaction $capturedTransaction,
        int $amountMinor,
        string $idempotencyKey,
    ): GatewayRefundResult;
}

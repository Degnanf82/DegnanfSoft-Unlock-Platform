<?php

namespace App\Services\Payments;

use App\Data\Payments\VerifiedPaymentWebhook;
use App\Models\PaymentWebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentWebhookEventRecorder
{
    public function record(VerifiedPaymentWebhook $webhook): PaymentWebhookEvent
    {
        if (trim($webhook->provider) === '' || trim($webhook->eventId) === ''
            || ! preg_match('/^[a-f0-9]{64}$/', $webhook->payloadSha256)) {
            throw ValidationException::withMessages(['webhook' => 'Verified webhook metadata is invalid.']);
        }

        return DB::transaction(function () use ($webhook): PaymentWebhookEvent {
            DB::table('payment_webhook_events')->insertOrIgnore([
                'provider' => $webhook->provider,
                'event_id' => $webhook->eventId,
                'payload_sha256' => $webhook->payloadSha256,
                'status' => 'received',
                'received_at' => now(),
            ]);

            $record = PaymentWebhookEvent::query()
                ->where('provider', $webhook->provider)
                ->where('event_id', $webhook->eventId)
                ->firstOrFail();

            if (! hash_equals($record->payload_sha256, $webhook->payloadSha256)) {
                throw ValidationException::withMessages(['webhook' => 'A provider event ID was replayed with a different payload.']);
            }

            return $record;
        });
    }
}

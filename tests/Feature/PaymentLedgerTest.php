<?php

namespace Tests\Feature;

use App\Data\Payments\VerifiedPaymentWebhook;
use App\Enums\PaymentIntentStatus;
use App\Enums\PaymentTransactionType;
use App\Models\Order;
use App\Models\PaymentIntent;
use App\Models\ServiceCategory;
use App\Models\ServiceOffering;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Services\Payments\PaymentLedger;
use App\Services\Payments\PaymentWebhookEventRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_capture_is_idempotent_and_moves_intent_to_succeeded(): void
    {
        $intent = $this->paymentIntent(2999);
        $ledger = app(PaymentLedger::class);

        $first = $ledger->recordCapture($intent, 'capture-001', 2999, 'GBP');
        $second = $ledger->recordCapture($intent, 'capture-001', 2999, 'GBP');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(PaymentTransactionType::Capture, $first->type);
        $this->assertSame(PaymentIntentStatus::Succeeded, $intent->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_capture_must_match_intent_amount_and_currency(): void
    {
        $intent = $this->paymentIntent(2999);
        $ledger = app(PaymentLedger::class);

        try {
            $ledger->recordCapture($intent, 'capture-wrong-amount', 3000, 'GBP');
            $this->fail('A mismatched capture amount should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        try {
            $ledger->recordCapture($intent, 'capture-wrong-currency', 2999, 'USD');
            $this->fail('A mismatched capture currency should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $this->assertDatabaseCount('payment_transactions', 0);
        $this->assertSame(PaymentIntentStatus::Pending, $intent->fresh()->status);
    }

    public function test_partial_refunds_cannot_exceed_the_original_capture(): void
    {
        $intent = $this->paymentIntent(10000);
        $ledger = app(PaymentLedger::class);
        $capture = $ledger->recordCapture($intent, 'capture-10000', 10000, 'GBP');

        $ledger->recordRefund($capture, 'refund-4000', 4000, 'GBP');
        $ledger->recordRefund($capture, 'refund-6000', 6000, 'GBP');

        $this->assertSame(PaymentIntentStatus::Refunded, $intent->fresh()->status);
        $this->assertSame(3, $intent->transactions()->count());

        try {
            $ledger->recordRefund($capture, 'refund-extra', 1, 'GBP');
            $this->fail('Refunds above the captured amount must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('refund', $exception->errors());
        }

        $this->assertSame(3, $intent->transactions()->count());
    }

    public function test_duplicate_refund_provider_transaction_is_idempotent(): void
    {
        $intent = $this->paymentIntent(5000);
        $ledger = app(PaymentLedger::class);
        $capture = $ledger->recordCapture($intent, 'capture-5000', 5000, 'GBP');

        $first = $ledger->recordRefund($capture, 'refund-1000', 1000, 'GBP');
        $second = $ledger->recordRefund($capture, 'refund-1000', 1000, 'GBP');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(2, $intent->transactions()->count());
    }

    public function test_webhook_event_recording_is_idempotent_and_detects_payload_conflicts(): void
    {
        $recorder = app(PaymentWebhookEventRecorder::class);
        $hash = hash('sha256', 'verified-provider-event-payload');

        $first = $recorder->record(new VerifiedPaymentWebhook('example-gateway', 'evt-001', $hash));
        $second = $recorder->record(new VerifiedPaymentWebhook('example-gateway', 'evt-001', $hash));

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('payment_webhook_events', 1);

        try {
            $recorder->record(new VerifiedPaymentWebhook('example-gateway', 'evt-001', hash('sha256', 'different-payload')));
            $this->fail('A reused provider event ID with different payload must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('webhook', $exception->errors());
        }

        $this->assertDatabaseCount('payment_webhook_events', 1);
    }

    private function paymentIntent(int $amountMinor): PaymentIntent
    {
        $customer = User::factory()->create();
        $category = ServiceCategory::query()->create([
            'name' => 'Payment test category',
            'slug' => 'payment-test-category-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $provider = ServiceProvider::query()->create([
            'name' => 'Payment test provider',
            'slug' => 'payment-test-provider-'.Str::lower(Str::random(6)),
            'is_active' => true,
            'authorization_verified_at' => now(),
        ]);
        $offering = ServiceOffering::query()->create([
            'service_category_id' => $category->id,
            'service_provider_id' => $provider->id,
            'name' => 'Payment test service',
            'slug' => 'payment-test-service-'.Str::lower(Str::random(6)),
            'description' => 'Test service.',
            'price' => number_format($amountMinor / 100, 2, '.', ''),
            'currency' => 'GBP',
            'requires_customer_authorization' => true,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $order = Order::query()->create([
            'order_number' => 'DSP-'.Str::upper((string) Str::ulid()),
            'customer_id' => $customer->id,
            'service_offering_id' => $offering->id,
            'service_provider_id' => $provider->id,
            'service_name_snapshot' => $offering->name,
            'provider_name_snapshot' => $provider->name,
            'price_snapshot' => $offering->price,
            'currency_snapshot' => 'GBP',
            'status' => 'submitted',
            'authorized_by_owner' => true,
            'authorization_statement_version' => 'device-owner-authority-v1',
            'authorized_at' => now(),
        ]);

        return PaymentIntent::query()->create([
            'order_id' => $order->id,
            'provider' => 'example-gateway',
            'idempotency_key' => 'order-'.$order->order_number.'-payment-1',
            'amount_minor' => $amountMinor,
            'currency' => 'GBP',
            'status' => PaymentIntentStatus::Pending,
        ]);
    }
}

<?php

namespace App\Services\Payments;

use App\Enums\PaymentIntentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\PaymentTransactionType;
use App\Models\AuditEvent;
use App\Models\PaymentIntent;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentLedger
{
    public function recordCapture(
        PaymentIntent $intent,
        string $providerTransactionId,
        int $amountMinor,
        string $currency,
        ?string $providerReference = null,
    ): PaymentTransaction {
        $this->validateMoney($amountMinor, $currency);
        $this->validateProviderTransactionId($providerTransactionId);

        return DB::transaction(function () use ($intent, $providerTransactionId, $amountMinor, $currency, $providerReference): PaymentTransaction {
            $locked = PaymentIntent::query()->whereKey($intent->getKey())->lockForUpdate()->firstOrFail();
            $existing = $this->findExisting($locked->provider, $providerTransactionId);

            if ($existing) {
                $this->assertSameTransaction($existing, $locked, PaymentTransactionType::Capture, $amountMinor, $currency);

                return $existing;
            }

            if (! in_array($locked->status, [PaymentIntentStatus::Pending, PaymentIntentStatus::RequiresAction], true)) {
                throw ValidationException::withMessages(['payment' => 'This payment intent cannot be captured in its current state.']);
            }

            if ($amountMinor !== (int) $locked->amount_minor || $currency !== $locked->currency) {
                throw ValidationException::withMessages(['payment' => 'Capture amount and currency must match the payment intent exactly.']);
            }

            $transaction = PaymentTransaction::query()->create([
                'payment_intent_id' => $locked->getKey(),
                'provider' => $locked->provider,
                'provider_transaction_id' => $providerTransactionId,
                'type' => PaymentTransactionType::Capture,
                'status' => PaymentTransactionStatus::Succeeded,
                'amount_minor' => $amountMinor,
                'currency' => $currency,
                'provider_reference' => $providerReference,
                'occurred_at' => now(),
            ]);

            $locked->update(['status' => PaymentIntentStatus::Succeeded]);
            $this->audit($locked, 'payment.capture.recorded', $transaction);

            return $transaction;
        });
    }

    public function recordRefund(
        PaymentTransaction $capturedTransaction,
        string $providerTransactionId,
        int $amountMinor,
        string $currency,
        ?string $providerReference = null,
    ): PaymentTransaction {
        $this->validateMoney($amountMinor, $currency);
        $this->validateProviderTransactionId($providerTransactionId);

        return DB::transaction(function () use ($capturedTransaction, $providerTransactionId, $amountMinor, $currency, $providerReference): PaymentTransaction {
            $capture = PaymentTransaction::query()->whereKey($capturedTransaction->getKey())->lockForUpdate()->firstOrFail();
            $intent = PaymentIntent::query()->whereKey($capture->payment_intent_id)->lockForUpdate()->firstOrFail();
            $existing = $this->findExisting($intent->provider, $providerTransactionId);

            if ($existing) {
                $this->assertSameTransaction($existing, $intent, PaymentTransactionType::Refund, $amountMinor, $currency);

                return $existing;
            }

            if ($capture->type !== PaymentTransactionType::Capture || $capture->status !== PaymentTransactionStatus::Succeeded) {
                throw ValidationException::withMessages(['refund' => 'Refunds must reference a successful capture.']);
            }

            if ($currency !== $capture->currency) {
                throw ValidationException::withMessages(['refund' => 'Refund currency must match the original capture.']);
            }

            $alreadyRefunded = (int) PaymentTransaction::query()
                ->where('payment_intent_id', $intent->getKey())
                ->where('type', PaymentTransactionType::Refund->value)
                ->where('status', PaymentTransactionStatus::Succeeded->value)
                ->sum('amount_minor');

            $remaining = (int) $capture->amount_minor - $alreadyRefunded;

            if ($amountMinor > $remaining) {
                throw ValidationException::withMessages(['refund' => 'Refund exceeds the remaining captured amount.']);
            }

            $transaction = PaymentTransaction::query()->create([
                'payment_intent_id' => $intent->getKey(),
                'provider' => $intent->provider,
                'provider_transaction_id' => $providerTransactionId,
                'type' => PaymentTransactionType::Refund,
                'status' => PaymentTransactionStatus::Succeeded,
                'amount_minor' => $amountMinor,
                'currency' => $currency,
                'provider_reference' => $providerReference,
                'occurred_at' => now(),
            ]);

            $newRefundTotal = $alreadyRefunded + $amountMinor;
            $intent->update([
                'status' => $newRefundTotal === (int) $capture->amount_minor
                    ? PaymentIntentStatus::Refunded
                    : PaymentIntentStatus::PartiallyRefunded,
            ]);
            $this->audit($intent, 'payment.refund.recorded', $transaction);

            return $transaction;
        });
    }

    private function findExisting(string $provider, string $providerTransactionId): ?PaymentTransaction
    {
        return PaymentTransaction::query()
            ->where('provider', $provider)
            ->where('provider_transaction_id', $providerTransactionId)
            ->first();
    }

    private function assertSameTransaction(
        PaymentTransaction $existing,
        PaymentIntent $intent,
        PaymentTransactionType $type,
        int $amountMinor,
        string $currency,
    ): void {
        if ((int) $existing->payment_intent_id !== (int) $intent->getKey()
            || $existing->type !== $type
            || (int) $existing->amount_minor !== $amountMinor
            || $existing->currency !== $currency) {
            throw ValidationException::withMessages(['payment' => 'A provider transaction ID was reused with conflicting payment details.']);
        }
    }

    private function validateMoney(int $amountMinor, string $currency): void
    {
        if ($amountMinor <= 0 || ! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw ValidationException::withMessages(['amount' => 'Amount must be positive minor units and currency must be a three-letter uppercase code.']);
        }
    }

    private function validateProviderTransactionId(string $providerTransactionId): void
    {
        if (trim($providerTransactionId) === '' || mb_strlen($providerTransactionId) > 190) {
            throw ValidationException::withMessages(['payment' => 'Provider transaction ID is invalid.']);
        }
    }

    private function audit(PaymentIntent $intent, string $event, PaymentTransaction $transaction): void
    {
        AuditEvent::query()->create([
            'event_key' => $event,
            'subject_type' => PaymentIntent::class,
            'subject_id' => $intent->getKey(),
            'metadata' => [
                'provider' => $intent->provider,
                'transaction_id' => $transaction->getKey(),
                'type' => $transaction->type->value,
                'amount_minor' => $transaction->amount_minor,
                'currency' => $transaction->currency,
            ],
            'occurred_at' => now(),
        ]);
    }
}

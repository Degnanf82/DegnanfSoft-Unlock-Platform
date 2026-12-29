# Payments foundation

## Current implementation boundary

The application currently provides a provider-neutral ledger and gateway contract only. There is no live payment provider, checkout redirect, webhook HTTP endpoint, wallet or production payment processing.

A concrete provider must be selected and approved before an adapter or webhook route is implemented.

## Money representation

- Store amounts as integer minor units (for example GBP 12.34 = 1234).
- Store currency as a three-letter uppercase code.
- Never use floating-point arithmetic for payment amounts.
- A payment intent snapshots the order amount and currency.
- Provider transaction IDs are unique per provider.

## Ledger

- payment_intents represent the expected collection for an order.
- payment_transactions records captures and refunds as append-only entries.
- Successful captures must exactly match the intent amount and currency in this initial implementation.
- Refunds must reference a successful capture, use the same currency and cannot exceed the remaining captured amount.
- Payment intent status is a projection of ledger activity; ledger rows are not edited to change history.
- Payment transactions have no update/delete workflow.

## Webhook idempotency

A verified provider event is keyed by provider + event_id. Only its SHA-256 payload hash is stored; raw webhook payloads are not persisted. Repeated deliveries with the same event ID and hash return the existing event. Reuse of an event ID with a different hash is rejected.

The adapter contract requires signature, timestamp and replay-window verification before it returns a VerifiedPaymentWebhook. The contract is not a substitute for an implemented provider adapter.

## Secrets and prohibited storage

Never store:
- Card numbers or CVV.
- Bank login credentials.
- Payment-provider API secrets or webhook signing secrets.
- Private keys or wallet seed phrases.
- Raw provider webhook payloads containing personal/payment data.

Secrets remain in environment configuration or a dedicated secret store. Payment metadata must be minimized.

## Deferred decisions

- First card/payment providers.
- Whether PayPal or any cryptocurrency payment rails are in scope.
- Supported/settlement currencies.
- Whether customer wallet/credits are required. No wallet is enabled by default.
- Production reconciliation and refund operational policy.

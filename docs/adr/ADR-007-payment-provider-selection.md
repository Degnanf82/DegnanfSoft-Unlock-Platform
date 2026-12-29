# ADR-007: Defer concrete payment provider selection

- **Status:** Accepted — provider-neutral foundation only.
- **Date:** 2026-12-29

## Context

The platform needs payment collection and refunds, but the first provider(s), payment methods, settlement currencies and wallet requirements have not been selected. Choosing a provider prematurely could introduce recurring costs, unsupported hosting requirements or compliance obligations that are not wanted.

## Decision

Implement a provider-neutral payment intent, integer-minor-unit transaction ledger, refund bounds and webhook idempotency first. Do not implement a live adapter or public webhook endpoint until the product owner selects the provider(s) and their commercial/compliance requirements are reviewed.

Do not enable a customer wallet or crypto payment method by default.

## Consequences

The application has no production payment processing today. A gateway selection ADR, sandbox credentials, signature verification tests, retry/replay tests, refund tests and reconciliation checks are required before production payments can be enabled.

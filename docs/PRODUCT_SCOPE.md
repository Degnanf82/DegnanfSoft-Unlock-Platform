# Product scope and requirements

## Vision

Build a commercially licensable, self-hostable service-commerce platform for legitimate device services. It should provide the operational capabilities of a professional unlocking/service website while improving maintainability, security, transparency and deployment flexibility.

This is an original implementation. Do not copy proprietary source code, branding, text, database contents or protected design assets from third-party products.

## Target operators

- Independent repair and device-service businesses.
- Authorized service providers and resellers.
- Businesses operating one or more storefronts or service desks.
- Platform owners licensing installations to other businesses.

## Core modules

1. **Identity and access** — customer accounts, staff accounts, roles, permissions, secure sessions and optional MFA.
2. **Catalogue** — categories, service definitions, provider routing, supported device/network metadata, price, currency, estimated turnaround, availability and terms.
3. **Storefront** — responsive service discovery, search/filter, cart, checkout and customer-facing policies.
4. **Orders** — order creation, status transitions, assignment, provider submission, fulfilment, cancellation and refunds.
5. **Customer portal** — order history, status tracking, invoices/receipts, support conversations and profile.
6. **Payments** — provider adapter interface, payment intents/references, verified webhooks, refunds and reconciliation.
7. **Wallet and credits (optional)** — double-entry-style immutable ledger; no direct balance edits. Enable only after accounting and consumer-law review.
8. **Notifications** — email first; optional Telegram Bot API integration. Notifications must not expose sensitive device or customer data.
9. **Administration** — dashboard, staff management, catalogue, orders, customers, providers, settings, audit logs and reports.
10. **Localization** — translation files, locale-aware formatting, configurable currencies and tax settings.
11. **Operations** — installer, migrations, health checks, structured logs, backups, restore and safe updates.
12. **Licensing** — DegnanfSoft-issued commercial license, activation, entitlement checks, renewal/expiry policy and documented offline mode.

## Non-functional requirements

- PHP 8.3+ target, with supported versions revalidated at release time.
- MySQL 8 / compatible MariaDB target, subject to compatibility testing.
- Works on supported shared hosting and on a VPS/private server.
- No mandatory external AI services or metered AI dependencies.
- Responsive UI, accessible forms and clear error states.
- Secure-by-default configuration and least-privilege permissions.
- Idempotent payment webhooks and auditable financial changes.
- Database migrations and tested backup/restore procedures.
- No secrets committed to source control.
- Automated tests for authorization, order state transitions, money handling and payment events.

## Explicit exclusions

The product must not provide, advertise, automate or route orders for:
- Stolen-device processing or services intended to conceal stolen status.
- Unauthorized account access or account takeover.
- Anti-theft, activation-lock, FRP or similar security-control bypass.
- IMEI/serial alteration, cloning or rewriting.
- Fraudulent payment, identity or ownership claims.
- Unauthorized interception, surveillance or access to communications.

Legitimate carrier/network unlock requests may be supported only where the customer has authority over the device and the provider is authorized to perform the service. The exact service taxonomy and evidence requirements require legal/provider review.

## Initial release acceptance criteria

- A clean installation can be completed from documented instructions.
- Admin can create and publish a lawful service with transparent price and turnaround.
- A customer can register, place an order and view its status.
- Staff can process an order through validated status transitions.
- Payment state is based on verified provider confirmation, never a browser redirect alone.
- Every financial adjustment and privileged action is audit logged.
- Backups can be restored on a clean compatible installation.
- The same release passes the shared-hosting and VPS deployment test plans.

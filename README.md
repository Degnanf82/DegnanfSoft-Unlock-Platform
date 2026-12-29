# DegnanfSoft Unlock Platform

A self-hostable, commercially licensable platform for managing legitimate device-service catalogues, customer orders, fulfilment, payments, support and administration.

## Product principles

- No AI features, AI APIs, agents, tokens or recurring AI costs.
- Independent product and repository. No code or credentials shared with other DegnanfSoft projects.
- Deployable on compatible PHP shared hosting and on a VPS or privately managed server.
- Responsive customer storefront and administration portal.
- Modular architecture with documented APIs, migrations, backups and upgrade paths.
- Security, privacy, auditability and lawful service fulfilment are foundational requirements.

## Planned capabilities

- Service catalogue with categories, providers, pricing, availability and estimated turnaround.
- Customer accounts, order placement, order tracking and notifications.
- Order lifecycle, fulfilment queue, internal notes and customer support.
- Payment-provider adapters, refunds and a complete transaction ledger.
- Optional customer wallet/credits, with immutable ledger entries.
- Multi-language, multi-currency, configurable tax and business settings.
- Telegram bot notifications as an optional integration.
- Installation wizard, health checks, backup/restore and versioned updates.
- Proprietary licensing with signed offline documents and optional online activation.

## Technology direction

Laravel 13 with PHP 8.3+ is the selected baseline (ADR-005), subject to the shared-hosting compatibility gate. CI verifies migrations on MySQL 8.0 and MariaDB 11.4 and runs feature tests on PHP 8.3 and 8.4. The frontend is server-rendered and responsive; Node is not required on production hosting.

The preferred application shape is a **modular monolith**: one deployable application with strict domain boundaries. This is simpler to install and maintain than microservices while preserving future extensibility.

## Repository map

- docs/PRODUCT_SCOPE.md — product scope and boundaries.
- docs/ARCHITECTURE.md — architecture and technical decisions.
- docs/ROADMAP.md — phased delivery plan.
- docs/SECURITY.md — security, privacy and abuse-prevention requirements.
- docs/DEPLOYMENT.md — hosting and self-hosting deployment targets.
- docs/DATABASE.md — initial database schema and data boundaries.
- docs/LICENSING.md — licensing, signing keys and activation boundaries.

## Development status

**Phases 1–6 are merged.** The application includes Laravel foundation, customer/staff identity and permissions, verified service catalogue, customer order lifecycle with owner-authority consent, provider-neutral payment/refund ledger, customer email notifications and a CLI installer/preflight. The last Phase 6 baseline passed 37 tests / 152 assertions on PHP 8.3/8.4 and migration checks on MySQL 8.0/MariaDB 11.4.

**Phase 7 licensing foundation is merged.** Ed25519 license issuance, one-time license-key display, hashed key storage and offline signature/expiry verification are implemented. Online activation, heartbeat and deactivation are also merged, with hashed installation identities/secrets and optional installation-limit enforcement. The latest activation CI passed 49 tests / 196 assertions on PHP 8.3 and 8.4 and migrations on MySQL 8.0/MariaDB 11.4.

Still outstanding: signed offline activation receipts and revocation snapshots, license administration/transfer and key rotation, concurrency testing on a real MySQL/MariaDB workflow, Composer lock-file pinning, automated backup/restore, real cPanel/Plesk and VPS deployment tests, production SMTP verification, TOTP MFA implementation and a concrete payment-provider sandbox integration. No production hosting certification or live payment integration is claimed.

## Safety and lawful-use boundary

The platform is for services performed with the device owner's authority and by appropriately authorized providers. It must not offer or facilitate theft, fraud, unauthorized account access, security-control circumvention, anti-theft/activation-lock/FRP bypass, or alteration of device identifiers such as IMEI.

## License

Source-code licensing and commercial distribution terms have not yet been selected. Do not assume this repository is open source or redistribute it until a license is approved.

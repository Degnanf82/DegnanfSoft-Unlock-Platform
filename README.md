# DegnanfSoft Unlock Platform

A self-hostable, commercially licensable platform for managing legitimate device-service catalogues, customer orders, fulfilment, payments, support and administration.

## Product principles

- AI features and integrations are optional: contributors may propose and implement them when they add value.
- No paid AI API, token usage or recurring AI infrastructure is a mandatory dependency; any optional AI costs must be clearly disclosed.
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
- Application licensing with signed offline documents and optional online activation.

## Technology direction

Laravel 13 with PHP 8.3+ is the selected baseline (ADR-005), subject to the shared-hosting compatibility gate. CI verifies migrations on MySQL 8.0 and MariaDB 11.4 and runs feature tests on PHP 8.3 and 8.4. The frontend is server-rendered and responsive; Node is not required on production hosting.

The preferred application shape is a **modular monolith**: one deployable application with strict domain boundaries. This is simpler to install and maintain than microservices while preserving future extensibility.

## Repository map

- docs/PRODUCT_SCOPE.md — product scope and boundaries.
- docs/ARCHITECTURE.md — architecture and technical decisions.
- docs/ROADMAP.md — phased delivery plan.
- docs/COMMUNITY.md — how to participate, test, contribute and sponsor.
- docs/SECURITY.md — security, privacy and abuse-prevention requirements.
- docs/DEPLOYMENT.md — hosting and self-hosting deployment targets.
- docs/DATABASE.md — initial database schema and data boundaries.
- docs/LICENSING.md — source-code and application licensing.
- docs/CONTRIBUTOR_RIGHTS.md — contributor rights and dual-licensing gate.

## Development status

**Phases 1–6 are merged.** The application includes Laravel foundation, customer/staff identity and permissions, verified service catalogue, customer order lifecycle with owner-authority consent, provider-neutral payment/refund ledger, customer email notifications and a CLI installer/preflight. The last Phase 6 baseline passed 37 tests / 152 assertions on PHP 8.3/8.4 and migration checks on MySQL 8.0/MariaDB 11.4.

**Phase 7 licensing foundation and administration are merged.** Ed25519 licence issuance, one-time licence-key display, hashed key storage, offline signature/expiry verification, online activation/heartbeat/deactivation, audited licence suspension/revocation and installation deactivation are implemented. Activation returns a signed receipt, and administrators can export signed revocation snapshots.

Still outstanding: customer-side verification of signed receipts and revocation snapshots, secure snapshot delivery/refresh and clock-tamper handling, signing-key rotation/export/recovery, concurrency tests on real MySQL/MariaDB operations, Composer lock-file pinning, automated backup/restore, representative cPanel/Plesk and VPS deployment tests, production SMTP verification, MFA implementation and a concrete payment-provider sandbox integration. No production hosting certification, complete offline client enforcement or live payment integration is claimed.

## Community participation

We welcome testers, PHP/Laravel developers, hosting specialists, security reviewers, translators and documentation contributors. See the [community guide](docs/COMMUNITY.md) and the [open community call](https://github.com/Degnanf82/DegnanfSoft-Unlock-Platform/issues/29) for current priorities and ways to help. Code contributions remain subject to the contributor-rights gate described in [CONTRIBUTING.md](CONTRIBUTING.md).

## Sponsorship

If this project is useful to you, you can support its ongoing maintenance through [GitHub Sponsors](https://github.com/sponsors/Degnanf82). Sponsorship is voluntary and does not purchase support, priority, features, a commercial licence or any other entitlement unless a separate written agreement explicitly says so.

## Safety and lawful-use boundary

The platform is for services performed with the device owner's authority and by appropriately authorized providers. It must not offer or facilitate theft, fraud, unauthorized account access, security-control circumvention, anti-theft/activation-lock/FRP bypass, or alteration of device identifiers such as IMEI.

## Source-code licence and commercial option

The source code is licensed under **GNU AGPL-3.0-or-later**; see [LICENSE](LICENSE). The copyright holder may separately offer a commercial licence under a written agreement. Commercial pricing and terms have not been set.

Third-party contributions require a legally reviewed CLA or equivalent rights arrangement before they can be included in the dual-licensing programme. Until that process is adopted and published, external code contributions must not be merged for commercial relicensing. See [docs/LICENSING.md](docs/LICENSING.md) and [docs/CONTRIBUTOR_RIGHTS.md](docs/CONTRIBUTOR_RIGHTS.md).

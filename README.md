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
- Proprietary licensing for customer installations, with online and controlled offline activation modes to be designed.

## Technology direction

Laravel 13 with PHP 8.3+ is the selected baseline (ADR-005), subject to the shared-hosting compatibility gate. CI verifies the migration set on MySQL 8.0 and MariaDB 11.4, and runs feature tests on PHP 8.3 and 8.4. The frontend will be server-rendered and responsive; Node will not be required on production hosting.

The preferred application shape is a **modular monolith**: one deployable application with strict domain boundaries. This is simpler to install and maintain than microservices while preserving future extensibility.

## Repository map

- `docs/PRODUCT_SCOPE.md` — product scope and boundaries.
- `docs/ARCHITECTURE.md` — architecture and technical decisions.
- `docs/ROADMAP.md` — phased delivery plan.
- `docs/SECURITY.md` — security, privacy and abuse-prevention requirements.
- `docs/DEPLOYMENT.md` — hosting and self-hosting deployment targets.
- `docs/DATABASE.md` — initial database schema and data boundaries.

## Development status

**Phases 1–4 foundation, identity, catalogue and customer order workflow are merged.** CI passes 28 tests / 112 assertions on PHP 8.3 and 8.4 and migration checks on MySQL 8.0/MariaDB 11.4. The application includes customer accounts, granular permissions, provider verification, public catalogue, versioned owner-authority consent, customer order tracking and staff fulfilment status history. Phase 5 provider-neutral payment ledger is merged; no live gateway is enabled. CI passes 33 tests / 130 assertions on PHP 8.3/8.4 and MySQL 8.0/MariaDB 11.4 migration checks. Phase 6 operations foundation is merged: customer email notifications, installation preflight, CLI installer lock and operator-confirmed mail test. CI passes 37 tests / 152 assertions on PHP 8.3/8.4 and MySQL 8.0/MariaDB 11.4 migration checks. Automated backups, real cPanel/Plesk and VPS tests, Composer lock-file pinning, production SMTP verification, TOTP MFA implementation and concrete payment-provider integration remain outstanding.

## Safety and lawful-use boundary

The platform is for services performed with the device owner's authority and by appropriately authorized providers. It must not offer or facilitate theft, fraud, unauthorized account access, security-control circumvention, anti-theft/activation-lock/FRP bypass, or alteration of device identifiers such as IMEI.

## License

Source-code licensing and commercial distribution terms have not yet been selected. Do not assume this repository is open source or redistribute it until a license is approved.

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

The initial target is a PHP 8.3+ application with MySQL 8 / compatible MariaDB, Composer, a REST API and a responsive web interface. Framework and exact minimum database versions will be finalized through a compatibility spike before production code is committed.

The preferred application shape is a **modular monolith**: one deployable application with strict domain boundaries. This is simpler to install and maintain than microservices while preserving future extensibility.

## Repository map

- `docs/PRODUCT_SCOPE.md` — product scope and boundaries.
- `docs/ARCHITECTURE.md` — architecture and technical decisions.
- `docs/ROADMAP.md` — phased delivery plan.
- `docs/SECURITY.md` — security, privacy and abuse-prevention requirements.
- `docs/DEPLOYMENT.md` — hosting and self-hosting deployment targets.

## Development status

**Phase 0 — Foundation and technical validation.** No production-ready application or payment integration is claimed yet. Decisions that depend on hosting compatibility, provider contracts or legal review remain explicitly open.

## Safety and lawful-use boundary

The platform is for services performed with the device owner's authority and by appropriately authorized providers. It must not offer or facilitate theft, fraud, unauthorized account access, security-control circumvention, anti-theft/activation-lock/FRP bypass, or alteration of device identifiers such as IMEI.

## License

Source-code licensing and commercial distribution terms have not yet been selected. Do not assume this repository is open source or redistribute it until a license is approved.

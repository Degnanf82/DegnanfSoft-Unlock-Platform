# Delivery roadmap

Work in small, reviewable phases. Every phase ends with tests, documentation updates and a deployable checkpoint. Do not claim a phase is complete until its acceptance criteria pass.

## Phase 0 — Foundation and technical validation
- Confirm repository privacy and project boundaries.
- Define product scope, lawful-use policy and architecture.
- Compare maintained PHP frameworks and select one with a documented ADR.
- Define coding standards, CI checks, secrets policy and test strategy.
- Validate the selected framework against representative shared hosting and VPS environments.

**Status:** framework baseline selected (Laravel 13 / PHP 8.3+). Actual shared-hosting compatibility remains an explicit gate.

## Phase 1 — Application skeleton
- Composer project and framework/bootstrap.
- Environment configuration and safe defaults.
- Database connection and first migration.
- Health/readiness endpoint.
- Error handling, structured logging and automated CI.
- Minimal responsive admin shell and public storefront shell.

**Exit:** clean install boots locally and in a deployment-like environment; tests and static checks pass.

## Phase 2 — Identity and permissions
- Customer registration/login/reset.
- Staff/admin login and role-based permissions.
- Session security, CSRF protection, rate limiting and optional MFA.
- Audit log foundation.

**Exit:** authorization tests cover every role and sensitive action.

## Phase 3 — Catalogue and storefront
- Categories, service records, pricing, currency and turnaround.
- Search/filter and service detail pages.
- Service eligibility, consent and policy acknowledgement.
- Admin catalogue management.

**Exit:** admin can publish a lawful service and customer can discover it.

## Phase 4 — Orders and customer portal
- Cart/checkout and order creation.
- Validated order state machine and status history.
- Staff queue, assignment and fulfilment notes.
- Customer order history and tracking.
- Email notifications.

**Exit:** full order lifecycle works without a payment gateway.

## Phase 5 — Payments and refunds
- Payment adapter contract and sandbox integration(s).
- Signed webhook verification and idempotency.
- Refund workflow and reconciliation.
- Immutable transaction ledger and audit trails.

**Exit:** verified payment lifecycle tested against duplicate, delayed, invalid and replayed webhook events.

## Phase 6 — Operations and integrations
- Optional Telegram notifications.
- Localization and multi-currency display.
- Tax configuration with clear jurisdiction-specific limitations.
- Installer, updater, backup and restore.
- Shared-hosting and VPS deployment guides.

**Exit:** clean installation, upgrade and restore tested on both deployment targets.

## Phase 7 — Commercial licensing
- License issuance and activation.
- Online validation and documented offline grace/activation mode.
- Installation binding, transfer/deactivation and support policy.
- License admin tools and customer documentation.

**Exit:** license enforcement is resilient to temporary network outages and does not expose signing secrets.

## Phase 8 — Hardening and release
- Threat model and security review.
- Accessibility, performance and compatibility checks.
- Data retention/export/deletion workflows.
- Legal review of terms, privacy, refunds, tax and service categories.
- Release packaging, changelog, support and upgrade policy.

**Exit:** release candidate passes the release checklist and documented installation matrix.

## Current status

Framework selection is documented. Executable application code, the shared-hosting proof-of-compatibility and VPS deployment proof remain outstanding.

# Delivery roadmap

Work in small, reviewable phases. Every phase ends with tests, documentation updates and a deployable checkpoint. Do not claim a phase is complete until its acceptance criteria pass.

## Phase 0 — Foundation and technical validation
- Confirm repository privacy and project boundaries.
- Define product scope, lawful-use policy and architecture.
- Compare maintained PHP frameworks and select one with a documented ADR.
- Define coding standards, CI checks, secrets policy and test strategy.
- Validate the selected framework against representative shared hosting and VPS environments.

**Status:** Laravel 13 / PHP 8.3+ selected and recorded in ADR-005. Framework comparison and CI baseline are complete. Real hosting-provider compatibility remains open.

## Phase 1 — Application skeleton
- [x] Composer project and framework/bootstrap.
- [x] Environment configuration and safe defaults.
- [x] Database connection and first migrations (platform settings and audit events).
- [x] Health/readiness endpoints.
- [x] Automated CI on PHP 8.3 and 8.4.
- [x] Migration smoke tests on MySQL 8.0 and MariaDB 11.4.
- [x] Minimal public landing page.
- [ ] Lock dependency versions in a committed Composer lock file.
- [ ] Complete structured error/logging policy and runtime health checks.
- [ ] Minimal protected admin shell.
- [ ] Test clean deployment on representative shared hosting and VPS.

**Status:** foundation and database schema merged. Phase 1 remains open for reproducible dependency locking, admin shell and real deployment proof.

## Phase 2 — Identity and permissions
- [x] Customer registration/login/logout/password reset.
- [x] Explicit customer, support, operator, manager and administrator role model.
- [x] Granular server-side permission middleware for staff/admin routes.
- [x] Session regeneration, password-reset session versioning, disabled-account invalidation and login throttling.
- [x] One-time interactive first-administrator CLI provisioning and audit event.
- [x] Automated tests for registration escalation, guest/customer boundaries, staff permissions, password reset and stale sessions.
- [ ] Configure and verify real production email delivery.
- [ ] Implement and test MFA for privileged accounts.

**Status:** identity/RBAC baseline merged in PR #7. CI passed 15 tests / 52 assertions on PHP 8.3 and 8.4, and migrations passed on MySQL 8.0 and MariaDB 11.4. Production SMTP verification and TOTP MFA implementation remain security-hardening tasks.

## Phase 3 — Catalogue and storefront
- [x] Category, provider and service-offering data models/migrations.
- [x] Public catalogue and service detail pages.
- [x] Admin catalogue management for categories, providers and offerings.
- [x] Human provider authorization verification, expiry and disable controls.
- [x] Publication gates and price/currency/turnaround validation.
- [x] Mandatory customer authorization flag that cannot be disabled from the form.
- [ ] CI/security review and deployment verification.
- [ ] Search/filter enhancements, localization and accessibility review.

**Status:** initial catalogue and storefront merged in PR #9. CI passed 22 tests / 79 assertions on PHP 8.3/8.4 and MySQL 8.0/MariaDB 11.4 migrations. Order-time consent capture remains in Phase 4.

## Phase 4 — Orders and customer portal
- [x] Customer order creation from published offerings.
- [x] Versioned owner-authority consent and timestamp.
- [x] Immutable service/provider/price/currency snapshots.
- [x] Customer order history and ownership-protected detail pages.
- [x] Staff queue and permission-protected status updates.
- [x] Explicit status state machine and append-only status history.
- [x] Internal notes separated from customer-visible updates.
- [x] Customer cancellation restricted to early states.
- [ ] Email notifications.

**Status:** order workflow merged in PR #11. CI passed 28 tests / 112 assertions on PHP 8.3/8.4 and migrations on MySQL 8.0/MariaDB 11.4. Email notifications remain pending production SMTP setup.

## Phase 5 — Payments and refunds
- [x] Provider-neutral payment intent and transaction schemas using integer minor units.
- [x] Append-only capture/refund ledger with refund-over-capture prevention.
- [x] Idempotent provider transaction recording.
- [x] Webhook event deduplication by provider/event ID and payload hash.
- [x] Gateway adapter contract requiring signature/timestamp/replay verification.
- [x] Audit events for capture and refund records.
- [ ] Select initial payment provider(s) and settlement currencies.
- [ ] Implement concrete sandbox adapter and signed webhook endpoint.
- [ ] Add provider-specific retry, invalid-signature and reconciliation tests.

**Status:** provider-neutral ledger merged in PR #13. CI passed 33 tests / 130 assertions on PHP 8.3/8.4 and MySQL 8.0/MariaDB 11.4 migrations. Concrete provider selection, signed webhook adapter, retry/replay handling and reconciliation remain open. Wallet/crypto rails are not enabled by default.

## Phase 6 — Operations and integrations
- [x] Customer order receipt and customer-visible status email notifications.
- [x] SMTP test command requiring explicit operator confirmation.
- [x] Installation preflight for PHP/extensions, key, HTTPS, mail, storage, public layout, DB and lock state.
- [x] CLI installer with atomic one-time lock and first-admin provisioning marker.
- [x] Shared-hosting/VPS installation and manual backup/restore guidance.
- [ ] Automated backup/restore tooling and verified clean restore.
- [ ] Real SMTP delivery test on the target host.
- [ ] Updater and optional Telegram integration.
- [ ] Localization and multi-currency display.

**Status:** operations/installer foundation merged in PR #15. CI passed 37 tests / 152 assertions on PHP 8.3/8.4 and MySQL/MariaDB migration checks. Automated backup/restore, real SMTP and hosting-provider certification remain open.

## Phase 7 — Commercial licensing
- [x] Ed25519 keypair generation with private key stored outside the public web root.
- [x] License issuance command with configurable plan/features/validity/installation limit.
- [x] Raw license key shown once; database stores only a SHA-256 hash.
- [x] Signed offline license document and local signature/expiry verification.
- [x] Rate-limited online activation, heartbeat and deactivation API.
- [x] Hashed application-generated installation identity and activation secret.
- [x] Optional installation-limit enforcement under a locked license transaction.
- [ ] Signed offline activation receipts and revocation snapshots.
- [ ] Admin suspend/revoke/reissue and customer transfer workflows.
- [ ] Public-key export/rotation tooling and support policy.
- [ ] Validate concurrent activation limits against MySQL/MariaDB.
- [ ] Product-owner decisions on pricing, lifetime/recurring terms, trial and offline grace period.

**Status:** Ed25519 issuance/offline verification merged in PR #17; online activation/heartbeat/deactivation merged in PR #19. Administrator suspension, revocation and installation deactivation for transfers are under review in PR #20. Signed offline receipts/revocation snapshots, reissue, customer self-service transfer, key rotation and MySQL/MariaDB concurrency validation remain open. No commercial pricing, billing term, default installation limit or offline grace period has been assumed.

## Phase 8 — Hardening and release
- Threat model and security review.
- Accessibility, performance and compatibility checks.
- Data retention/export/deletion workflows.
- Legal review of terms, privacy, refunds, tax and service categories.
- Release packaging, changelog, support and upgrade policy.

**Exit:** release candidate passes the release checklist and documented installation matrix.

## Current status

Laravel 13 application foundation and first database migrations are merged. CI verifies PHP 8.3/8.4 and MySQL 8.0/MariaDB 11.4 migrations. The next milestone is dependency locking and deployment/installer proof, then secure identity and permissions.

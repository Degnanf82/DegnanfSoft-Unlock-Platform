# Architecture

## Architectural style

Use a **modular monolith** with explicit domain boundaries. Deploy as one PHP application and one relational database. Do not introduce microservices, message brokers or mandatory cloud dependencies in the first release.

The codebase should separate:
- Domain rules and entities.
- Application use cases.
- Infrastructure adapters (database, mail, payment, Telegram, filesystem).
- HTTP controllers, validation and API serialization.
- Web presentation assets and templates.

Controllers must remain thin. Business rules belong in application/domain services and must be testable without HTTP.

## Proposed modules

- Identity & Access
- Customers
- Catalogue
- Orders & Fulfilment
- Providers
- Payments & Refunds
- Wallet/Ledger (feature-gated)
- Notifications
- Support
- Localization & Tax
- Administration & Audit
- Installation & Updates
- License Management

Modules communicate through application interfaces and explicit events. Avoid direct cross-module table writes.

## Deployment topology

### Shared hosting
- PHP application deployed to a supported hosting account.
- Web document root points only to the public directory.
- MySQL/MariaDB database.
- Composer dependencies installed during build/deployment where SSH/Composer is available; provide a documented release artifact for hosts without shell access.
- Cron-driven tasks where available; no persistent worker required for baseline functionality.
- No requirement for Docker, Redis, Node runtime or a continuously running process.
- Confirm required PHP extensions and document-root configuration before declaring a host compatible.

### VPS / private server
- Same application package and database engine.
- Nginx or Apache with PHP-FPM.
- Cron and optional system service for queued work.
- Optional Docker Compose deployment profile may be added after the plain deployment path is stable.

The application must not rely on a writable public directory. Store uploads, logs, cache and backups outside the web root.

## API strategy

- Versioned REST API under `/api/v1`.
- JSON request/response contracts.
- Server-side validation and authorization on every protected endpoint.
- Pagination, filtering and stable error format.
- Rate limits for authentication, checkout, order lookup and webhook endpoints.
- Idempotency keys for payment/order operations where retries are possible.
- API documentation generated from the implemented contract; do not document imaginary endpoints as shipped.

## Data principles

- Use UTC timestamps in storage and convert for display.
- Store monetary values as integer minor units plus ISO currency code; never use floating point for money.
- Preserve immutable transaction records and append compensating entries rather than rewriting financial history.
- Use foreign keys and appropriate unique constraints.
- Record status history and actor identity for order lifecycle changes.
- Minimize personal data and define retention/deletion workflows.
- Encrypt secrets and sensitive provider credentials at rest where practical; never log them.

## Selected technical baseline

- **Framework: Laravel 13**, selected for its maintained release, mature ecosystem, first-party testing/migrations/authentication building blocks and ability to run as a conventional PHP application.
- **PHP: 8.3 minimum** (Laravel 13 requirement); production deployments should use the newest PHP branch supported by both Laravel and the hosting provider, preferably PHP 8.4+ where available.
- **Database: MySQL 8.0+ or a MariaDB release verified by integration tests.** Exact MariaDB minimum remains subject to CI and hosting validation.
- Composer-managed dependencies and PSR-4 autoloading.
- Server-rendered responsive UI with progressive enhancement. Frontend assets are built in CI/release packaging; Node is not a production runtime dependency.
- Database-backed queue option; synchronous execution remains the shared-hosting fallback.
- PHPUnit/Pest-compatible automated test suite, static analysis and dependency vulnerability checks.

### Shared-hosting compatibility gate

Laravel 13 requires PHP 8.3+ and the PHP extensions listed in the official deployment requirements (including cURL, DOM, Fileinfo, Mbstring, OpenSSL, PDO, Session and XML, plus standard core extensions). A host is not certified merely because it advertises PHP support: its PHP-FPM/web SAPI, CLI PHP, document-root control, database version, upload limits, outbound HTTPS and cron capability must be tested.

If a shared host cannot point its document root at the application's `public/` directory, use a documented safe deployment layout that keeps all application source, vendor files, environment secrets and writable storage outside the public web root. Never solve this by exposing the project root.

## Decision records

### ADR-001: Modular monolith
Chosen for low operational overhead, shared-hosting compatibility and ease of installation. Revisit only when measured scale or isolation requirements justify extraction.

### ADR-002: No AI dependencies
The product must contain no AI feature, AI API call, model integration, agent, token-metered service or mandatory AI-related recurring cost.

### ADR-003: Two deployment targets
A single release artifact must support both compatible shared hosting and VPS/private hosting. Avoid infrastructure assumptions that make either target second-class.

### ADR-004: Original implementation
Use original code and design. Third-party demos may inform feature requirements only; do not copy their source, branding, text, database or proprietary assets.

### ADR-005: Laravel 13 baseline
Laravel 13 is selected as the application framework, with PHP 8.3 as the framework minimum. The choice is conditional on a successful shared-hosting compatibility spike. Do not require Redis, Docker, Node at runtime or persistent workers. If representative shared hosting cannot meet the safe deployment requirements, revisit the framework/packaging decision before building domain modules.

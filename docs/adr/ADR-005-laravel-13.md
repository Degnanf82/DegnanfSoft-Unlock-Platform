# ADR-005: Select Laravel 13 as the application framework

- Status: Accepted, conditional on shared-hosting compatibility proof
- Date: 2026-12-29

## Context

The product must run on both commercial PHP shared hosting and a VPS/private server. It needs mature authentication and authorization patterns, database migrations, validation, testing, queues that can fall back to synchronous/database execution, and a maintainable security/upgrade lifecycle. It must not require AI services, Redis, Docker, Node at production runtime, or persistent workers.

## Options considered

| Option | Strengths | Risks / trade-offs |
|---|---|---|
| Laravel 13 | Mature ecosystem; integrated routing, validation, migrations, queues, mail, security conventions and broad developer availability. PHP 8.3+; maintained release. | More framework conventions and dependency surface; safe shared-host deployment and asset packaging must be proven. |
| Symfony 7.4 LTS | Long support window; PHP 8.2+; strong component architecture and enterprise conventions. | More assembly/configuration for an integrated product; PHP 8.2 itself reaches end of security support at the end of 2026, so practical deployments should use newer PHP. |
| CodeIgniter 4 | Lightweight; modest baseline requirements; suitable for traditional PHP hosting. | Smaller integrated ecosystem for the broad set of product modules; latest-only maintenance policy and more choices to assemble ourselves. |

## Decision

Select Laravel 13, with PHP 8.3 as the minimum framework requirement. Production should use the newest PHP version supported by both Laravel and the hosting provider, preferably PHP 8.4+ where available.

Use a server-rendered responsive interface and progressive enhancement. Compile frontend assets during CI/release packaging. Do not require Node on the production server. Use synchronous execution or database-backed queues as the baseline; Redis and persistent workers are optional optimizations only.

## Consequences

Positive:
- Standardized migrations, validation, routing, sessions, CSRF protection, mail, testing and authorization foundations.
- Faster delivery of the customer portal, admin tools and order workflows.
- Easier recruitment and long-term maintenance due to ecosystem maturity.

Costs and constraints:
- The application must be packaged with its Composer dependencies.
- Web root must expose only the public directory; secrets and writable storage remain outside public access.
- Shared-hosting compatibility is conditional, not assumed. Verify PHP web/CLI versions, extensions, document-root configuration, database, outbound HTTPS, file permissions, upload limits and cron on a representative account.
- If the hosting target cannot meet the security layout, revisit this ADR before building domain modules.

## Rejected constraints

No mandatory AI integration, Redis, Docker, Node runtime, microservices or always-on worker.

## References

- Laravel release support: https://laravel.com/php/docs/releases
- Laravel deployment requirements: https://laravel.com/php/docs/deployment
- Symfony releases: https://symfony.com/releases
- CodeIgniter server requirements: https://codeigniter4.github.io/userguide/intro/requirements.html
- PHP supported versions: https://www.php.net/supported-versions.php

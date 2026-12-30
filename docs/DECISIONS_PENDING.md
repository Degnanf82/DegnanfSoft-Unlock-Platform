# Decisions pending

These items are intentionally open. Resolve them with evidence and record the decision before implementation depends on them.

## Technical

- **Framework:** Laravel 13 selected in ADR-005, conditional on shared-hosting compatibility validation.
- Minimum PHP: Laravel 13 requires PHP 8.3+. Prefer PHP 8.4+ in production where the host supports it and the branch remains security-supported.
- Database: MySQL 8.0+ baseline; test and publish an explicit MariaDB compatibility floor before release.
- Frontend: server-rendered responsive UI with progressive enhancement; build assets before deployment so production does not require Node.
- Background tasks: synchronous/database-backed baseline; cron optional for scheduled work; no mandatory Redis or persistent worker.
- Email delivery: SMTP baseline and optional provider adapters.
- File storage: local filesystem baseline outside public web root; optional S3-compatible adapter only if justified.
- Hosting compatibility: test actual shared-hosting accounts for PHP web/CLI parity, required extensions, database versions, outbound HTTPS, cron and file permissions.

## Commercial

- **Source-code licence:** decided — AGPL-3.0-or-later, with a separate commercial licence available by written agreement from the copyright holder where sufficient rights exist.
- Commercial agreement wording, pricing, billing model, support, permitted use and any commercial limits remain undecided.
- CLA or equivalent contributor rights agreement and legal review are required before accepting external code contributions for dual licensing.
- Application licence lifetime vs recurring terms, default installation limits, trial policy and offline grace period remain undecided.
- Whether wallet/credits is included in the first commercial release.
- Initial payment providers and supported countries.
- Product name/trademark review and final brand assets.

## Compliance and operations

- Final lawful service catalogue and provider verification requirements.
- UK privacy, consumer, refund, tax and payment compliance review.
- Data retention schedule and account deletion workflow.
- Supported hosting test matrix and release support policy.
- Complete historical secret scan and GitHub branch-protection/ruleset enforcement before public release.

## Rule

Do not silently turn an open decision into a permanent product promise. Record the evidence and rationale in an architecture decision record.

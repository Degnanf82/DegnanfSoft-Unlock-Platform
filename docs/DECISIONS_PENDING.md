# Decisions pending

These items are intentionally open. Resolve them with evidence and record the decision before implementation depends on them.

## Technical
- Framework: compare maintained PHP frameworks and a minimal custom stack against PHP support lifecycle, security response, shared-hosting constraints, migrations, testing and upgrade path.
- Minimum PHP and database versions: validate against real target hosts and framework requirements.
- Frontend strategy: server-rendered responsive UI versus progressive enhancement; avoid mandatory Node runtime on production hosting.
- Background tasks: cron-only baseline versus optional queue adapter.
- Email delivery: SMTP baseline and optional provider adapters.
- File storage: local filesystem baseline; optional S3-compatible adapter only if justified.

## Commercial
- Exact license model, pricing, activation limits, transfer policy and offline grace period.
- Whether wallet/credits is included in the first commercial release.
- Initial payment providers and supported countries.
- Product name/trademark review and final brand assets.
- Source-code distribution and end-user license terms.

## Compliance and operations
- Final lawful service catalogue and provider verification requirements.
- UK privacy, consumer, refund, tax and payment compliance review.
- Data retention schedule and account deletion workflow.
- Supported hosting test matrix and release support policy.

## Rule

Do not silently turn an open decision into a permanent product promise. Record the evidence and rationale in an architecture decision record.

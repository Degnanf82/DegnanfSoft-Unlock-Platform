# Database foundation

The initial schema is deliberately small. Business modules will add their own migrations as they are implemented.

## platform_settings

Stores non-secret platform configuration as structured JSON.

| Column | Purpose |
|---|---|
| `group` | Logical setting group (for example localization or storefront). |
| `key` | Unique stable setting key. |
| `value` | JSON value; may be null. |
| `is_public` | Whether a setting may be exposed through a future explicitly allow-listed public settings endpoint. |

**Never store provider passwords, API tokens, signing keys, payment secrets or other credentials in this table.** Secrets belong in environment configuration or a dedicated encrypted secret store with narrowly scoped access.

## audit_events

Append-oriented event history for security- and operations-relevant actions.

| Column | Purpose |
|---|---|
| `event_key` | Stable event identifier, not a user-facing sentence. |
| `actor_type`, `actor_id` | Optional polymorphic actor reference. |
| `subject_type`, `subject_id` | Optional polymorphic subject reference. |
| `metadata` | Structured, minimized event metadata. Never include passwords, tokens, payment credentials or full sensitive payloads. |
| `occurred_at` | Event timestamp. |

Audit records should be appended rather than edited to rewrite history. A future retention policy must define lawful retention and deletion/anonymization requirements.

## Compatibility

Migrations are designed for Laravel's supported MySQL connection and SQLite-based automated tests. MariaDB compatibility is not certified until the CI matrix and a representative hosting database have both been exercised.


## Service catalogue tables

- `service_categories` stores category names, slugs and active/display-order state.
- `service_providers` stores provider identity and human authorization-review metadata. It deliberately has no API credential columns.
- `service_offerings` stores category/provider references, decimal price, three-letter currency, turnaround hours, publication state and the mandatory customer-authorization flag.

Provider and category deletion is restricted while offerings refer to them, preserving catalogue history. Creator/updater references on offerings are nullable when staff accounts are deleted.

# Security Policy

## Project status

DegnanfSoft Unlock Platform is under active development and is not yet certified for production use. No supported production release is currently declared.

## Reporting a vulnerability

Please do not disclose suspected vulnerabilities in public issues, discussions, pull requests, screenshots or social posts.

If GitHub's **Report a vulnerability** option is available in this repository's Security tab, use that private reporting flow and include:
- A concise description and affected component.
- Reproduction steps and the minimum proof needed to validate the issue.
- Potential impact and any practical mitigations.
- The version, commit or branch you tested.

If private vulnerability reporting is not available, do not publish exploit details. Contact the repository owner through an existing private channel and request a secure reporting route before sending technical details.

Please do not include real customer data, credentials, private keys, activation secrets, payment data or personal information in a report.

## Response expectations

The project is maintained on a best-effort basis while under development. Acknowledgement, triage, fixes and coordinated disclosure timelines are not guaranteed until a formal security response process and supported releases are established.

Please allow the maintainer a reasonable opportunity to investigate and prepare a fix before any coordinated public disclosure.

## Scope and safe testing

Only test systems and data you own or have explicit permission to assess. Do not access, modify, delete or exfiltrate other users' data; disrupt services; conduct social engineering; or test against live third-party providers without authorization.

## Security-sensitive material

Never commit:
- `.env` files or production environment values.
- Ed25519 private signing keys or other private keys.
- Customer records, database dumps, backups or real payment/provider credentials.
- Activation secrets, bearer tokens, passwords or recovery codes.

Use synthetic test data and keep signing keys outside the repository and web root.

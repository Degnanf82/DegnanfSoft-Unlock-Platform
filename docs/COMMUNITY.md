# Community and project participation

DegnanfSoft Unlock Platform is an independently maintained, self-hostable platform for lawful, owner-authorised device services. We welcome constructive participation from developers, testers, hosting specialists, security reviewers, translators, documentation writers and service operators.

## Ways to help

- **Testers:** reproduce bugs, test supported PHP/database combinations and report deployment problems using synthetic data.
- **Developers:** propose focused improvements, tests and maintainable integrations. Start with an issue before investing in a large change.
- **Security reviewers:** report vulnerabilities privately using the repository's Security tab / published security policy. Do not publish exploit details or customer data in public issues.
- **Documentation and translation contributors:** improve setup guides, accessibility, language quality and examples.
- **Domain experts:** review lawful service workflows, provider onboarding, customer consent and operational requirements.
- **Sponsors:** help fund maintenance, security work, compatibility testing and documentation through [GitHub Sponsors](https://github.com/sponsors/Degnanf82).

## Current priorities

1. Reproducible dependency locking and clean installation checks.
2. Real-world cPanel/Plesk and VPS compatibility testing.
3. Automated backup and verified restore.
4. Privileged-account MFA and production email verification.
5. Customer-side signed licence receipt and revocation-snapshot verification.
6. MySQL/MariaDB concurrency tests for licensing and financial workflows.
7. Payment-provider sandbox integration after the owner selects a provider.

Check the [delivery roadmap](ROADMAP.md) before proposing work. Priorities may change after review.

## AI and external services

AI-assisted features and integrations are welcome when they provide measurable value and preserve privacy, security and maintainability. AI must remain optional: the core platform must not depend on a paid AI API, token quota or recurring AI service to operate. Every optional AI integration must document its provider, data sent, retention/privacy implications, fallback behavior, operational requirements and expected recurring costs. Do not submit credentials or real customer/device data.

## Project boundaries and lawful use

- Keep this repository independent. Do not reuse code, secrets, workflows, databases or release artefacts from another DegnanfSoft project without explicit project-specific approval.
- Only support services performed with the device owner's authority and by appropriately authorised providers.
- Do not propose theft, fraud, unauthorised account access, security-control circumvention, anti-theft/Activation Lock/FRP bypass, or alteration/cloning of device identifiers such as IMEI.
- Never include secrets, personal data, real customer records, payment data or real device identifiers in issues, pull requests, screenshots or test fixtures. Use synthetic examples.

## Contribution and licensing gate

You may open issues, discuss ideas, report bugs, help test, improve documentation and propose designs. External code pull requests may be submitted for review, but **third-party code cannot be merged for the commercial dual-licensing programme until a legally reviewed CLA or equivalent rights process is approved, published and enforced**. Contributors retain copyright unless they expressly agree otherwise. See [CONTRIBUTING.md](../CONTRIBUTING.md) and [Contributor rights](CONTRIBUTOR_RIGHTS.md).

## Sponsorship

Sponsorship is voluntary and supports ongoing project work. It does not automatically purchase support, priority, feature commitments, a commercial licence or other entitlement. Commercial terms require a separate written agreement.

## Getting started

1. Read [README](../README.md), [product scope](PRODUCT_SCOPE.md), [security policy](SECURITY.md) and [contribution rules](../CONTRIBUTING.md).
2. Search existing issues before opening a new one.
3. Describe the problem, expected behavior, reproduction steps and environment. Include PHP/database versions but never secrets or real user data.
4. For substantial changes, open an issue first so scope and acceptance criteria can be agreed.

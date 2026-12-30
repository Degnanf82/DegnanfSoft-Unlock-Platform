# Public release readiness plan

**Status: PRIVATE / NOT APPROVED FOR PUBLICATION**

This document defines the controlled route for opening DegnanfSoft Unlock Platform to external contributors. It does not change repository visibility, grant redistribution rights, select a software licence, or authorise a production release.

## 1. Recommended publication model

Use a **public source repository with contribution by pull request**, after the release gates below are complete.

The owner retains control of:
- the main branch, releases, product roadmap and merge decisions;
- commercial product branding, hosted services, trademarks and customer relationships;
- production infrastructure, signing keys, provider credentials and customer data;
- approval of any new integration that changes security, payment, licensing or lawful-use boundaries.

Contributors may propose changes through issues and pull requests. No contributor receives production access by default.

## 2. Licence decision — BLOCKER

The repository currently declares "license": "proprietary" in composer.json, and the README says source-code licensing is undecided. Do not describe the project as open source or invite code reuse until a root LICENSE file and matching package metadata are approved.

Options to review with qualified legal advice:

1. **AGPL-3.0-or-later plus a separate commercial licence** — a possible dual-licensing route for a network-served application. It requires clear ownership of contributions and a contributor agreement/CLA before accepting broad external contributions.
2. **Apache-2.0** — permissive and contributor-friendly, but allows commercial redistribution and forks under its terms; it does not preserve exclusive commercial control over derivative distributions.
3. **Proprietary source-available terms** — permits public inspection and contributions under defined terms, but is not open source and must state exactly what users may and may not do.

**Recommendation for evaluation:** assess AGPL dual licensing first because the product is intended to be commercially licensable while welcoming community improvements. This is a proposal, not a selected licence. Do not add a licence file, change Composer metadata, or accept external code contributions until the owner approves the exact model and contribution terms.

Before accepting contributions, decide whether a Developer Certificate of Origin (DCO) or Contributor Licence Agreement (CLA) is required, how copyright attribution works, and whether all contributors must sign it.

## 3. Mandatory security and privacy gate

Complete and record all checks before changing the repository to public:

- [ ] Review the full Git history, all branches, tags, releases, Actions logs and downloadable artifacts for secrets or private data; removing a secret from the latest tree is not enough.
- [ ] Rotate any credential that has ever been committed or exposed. Never publish production .env files, private Ed25519 signing keys, payment/provider credentials, API tokens, database dumps, customer records, real device identifiers or support evidence.
- [ ] Confirm .env, private storage, backups, generated files, local databases and build artifacts are excluded from Git. Keep only safe placeholders in .env.example.
- [ ] Run secret scanning and dependency vulnerability checks; enable Dependabot alerts and security updates where available.
- [ ] Review dependency licences and any third-party code, images, fonts, icons, sample data and documentation assets for redistribution rights.
- [ ] Review authentication, authorization, admin permissions, session handling, upload handling, webhooks, payment ledger, licensing/signing and installer/update paths.
- [ ] Confirm public demo/test data is synthetic. Do not publish internal support conversations, private roadmap notes or operational host details.
- [ ] Publish a private vulnerability-reporting route using GitHub Security Advisories or another monitored security contact. Do not ask reporters to post exploitable details in public issues.
- [ ] Add a root-level GitHub SECURITY.md that points to the responsible disclosure process and supported versions.
- [ ] Review the acceptable-use policy and ensure public docs do not provide workflows for stolen devices, account takeover, anti-theft/Activation Lock/FRP bypass, IMEI/serial alteration or other unauthorized access.

## 4. Repository governance

Configure these controls before publication:

- [ ] Protect main: require pull requests; block force pushes and branch deletion.
- [ ] Require the CI checks for PHP 8.3, PHP 8.4, MySQL 8.0 and MariaDB 11.4 to pass before merge.
- [ ] Require review for changes to authentication, authorization, licensing, cryptography, payments, installer/updater, deployment and security policy.
- [ ] Require CODEOWNERS review for sensitive paths once the owner/reviewer identity is confirmed.
- [ ] Restrict who can create releases and publish packages.
- [ ] Keep GitHub Actions permissions least-privilege; pin third-party actions to reviewed immutable commit SHAs where practical.
- [ ] Enable Dependabot alerts and security updates; schedule dependency updates rather than blindly merging them.
- [ ] Use focused feature branches and pull requests. Do not accept direct pushes to main.
- [ ] Define supported versions, release notes, versioning and a security-fix backport policy.

If GitHub plan or account capabilities do not support a particular protection feature, document the limitation and use the strongest available equivalent. Do not claim a control is enabled until it is verified in repository settings.

## 5. Contributor workflow

Every external contribution must:
1. Be submitted through a pull request against main.
2. Explain the user problem, design, security/privacy impact and deployment impact.
3. Include tests for behavior, permissions, money movement and state transitions as applicable.
4. Update relevant documentation and configuration examples.
5. Pass CI and dependency/security checks.
6. Respect the project boundaries: no code, credentials, workflows or artifacts imported from other DegnanfSoft repositories without separate explicit authorization.
7. Avoid AI APIs, agents, model calls or token-metered services; this product is intentionally designed without AI operating costs.
8. Preserve the lawful-use restrictions and customer authorization requirements.

Maintainers may close changes that introduce unsafe device-service capabilities, unverifiable providers, secret exposure, unnecessary dependencies, licensing ambiguity or unsupported hosting requirements.

## 6. Technical readiness items still to close

The platform has a working foundation, but public visibility must not be confused with production readiness. Track these items independently:

- [ ] Finish customer-side verification of signed offline activation receipts and revocation snapshots, including secure snapshot refresh and clock-tamper considerations.
- [ ] Complete signing-key rotation/export and recovery procedures; verify private-key backup and recovery without exposing key material.
- [ ] Add real MySQL/MariaDB concurrency tests for activation limits and financial/idempotency-sensitive operations.
- [ ] Pin and commit the Composer lock file for reproducible builds; review the current CI dependency-install strategy.
- [ ] Complete automated backup/restore tests and documented disaster recovery.
- [ ] Test installation, upgrades and rollback on representative cPanel/Plesk shared hosting and VPS environments.
- [ ] Implement and test MFA for privileged accounts.
- [ ] Verify production SMTP configuration and delivery behavior.
- [ ] Integrate at least one payment provider in sandbox mode, with signed webhook verification and idempotency tests, before claiming payment-provider support.
- [ ] Complete a focused external security review before handling real customer or payment data.

Do not advertise unimplemented items as available features. The current payment layer is provider-neutral; it is not evidence that a live payment gateway is configured.

## 7. Publication sequence

**Gate A — finish current engineering work**
- Merge only reviewed changes with all required CI checks green.
- Close or explicitly document the remaining technical readiness items.

**Gate B — legal and ownership**
- Approve the source licence, commercial dual-licensing terms if applicable, trademark treatment, and DCO/CLA.
- Confirm that all existing code and bundled assets can be published under the chosen terms.

**Gate C — security review**
- Complete the history/artifact/secret audit, rotate exposed credentials, run dependency checks and complete the security review.
- Add the responsible disclosure instructions and root-level security policy.

**Gate D — community preparation**
- Publish contribution guidance, issue templates, pull-request template, CODEOWNERS and a clear roadmap.
- Mark the project status accurately as development/beta until production gates are passed.

**Gate E — owner approval and visibility change**
- The repository owner explicitly approves the final licence and the exact public-release commit.
- Only then change GitHub visibility from private to public and verify the resulting public view, security policy, licence and branch controls.
- Announce that contributions are welcome, with no promise that every proposal will be accepted.

## 8. Current decision record

| Item | Current position |
|---|---|
| Repository visibility | Private |
| Source licence | Proprietary metadata; final public licence undecided |
| External contributions | Not yet open |
| Production credentials / signing keys | Must remain private |
| AI services | Not permitted |
| Cross-repository reuse | Requires separate explicit authorization |
| Public release | Blocked pending Gates A–D and owner approval |

**Owner approval required:** public visibility, final source licence, commercial licensing terms, and contributor agreement model. This plan alone does not approve any of those changes.

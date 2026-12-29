# ADR-006: Privileged account multi-factor authentication

- **Status:** Accepted design; implementation deferred to the security-hardening milestone.
- **Date:** 2026-12-29

## Context

Privileged staff and administrator accounts carry higher impact than customer accounts. The platform must not make SMS delivery or a paid third-party identity service a mandatory dependency, because the product must remain suitable for low-cost shared hosting and private servers.

## Decision

The preferred second factor is standards-based TOTP (RFC 6238), compatible with common authenticator applications. SMS is not a required factor.

The eventual implementation must:
- Allow privileged users to enrol TOTP after password re-authentication.
- Encrypt TOTP secrets at rest using application-managed encryption; never store plaintext secrets.
- Require a confirmation code before activating enrolment.
- Generate single-use recovery codes and store only secure hashes of those codes.
- Require a second factor for administrator accounts before production release.
- Rate-limit verification attempts and audit enrolment, disablement, recovery and failed verification without logging codes or secrets.
- Provide a documented recovery process that does not permit support staff to silently bypass MFA.
- Test replay prevention, clock-window behavior, recovery-code single use, account recovery and session invalidation.

## Consequences

TOTP does not require an SMS provider, external identity API or recurring AI/service fee. Implementation is not part of the current identity PR; privileged MFA remains a release-hardening requirement and must not be represented as active until shipped and tested.

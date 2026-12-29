# Security, privacy and acceptable use

## Security baseline

- Use maintained PHP/runtime and dependency versions; monitor security advisories.
- Keep secrets in environment variables or protected server-side configuration, never in Git.
- Keep the document root restricted to the public directory.
- Enforce HTTPS in production.
- Hash passwords with PHP's password hashing APIs using current secure defaults.
- Protect state-changing browser requests against CSRF.
- Escape output contextually to prevent XSS; use parameterized database queries.
- Validate input server-side and apply authorization checks at the use-case boundary.
- Apply rate limits and abuse monitoring to login, password reset, checkout, order lookup and webhooks.
- Use secure, HttpOnly, SameSite cookies and rotate session identifiers after authentication.
- Restrict uploads by type, size and content; store outside the public web root.
- Log security-relevant events without logging passwords, tokens, full payment data or unnecessary personal data.
- Provide least-privilege staff roles and require re-authentication for high-risk changes where appropriate.

## Payments and financial records

- Never store raw card numbers or CVV.
- Use hosted/tokenized payment-provider flows where possible.
- Verify webhook signatures and provider event authenticity.
- Treat browser return URLs as informational, not proof of payment.
- Make webhook processing idempotent.
- Keep immutable transaction history; corrections use reversal/compensating entries.
- Separate payment status, order status and refund status.
- Do not silently edit balances or financial records.

## Privacy

- Collect only information required to fulfil a legitimate service.
- Publish a clear privacy notice and retention schedule before launch.
- Support appropriate access, export, correction and deletion workflows, subject to lawful retention duties.
- Avoid exposing full IMEI/serial, email, phone or order details in public URLs and notifications.
- Define processor/controller responsibilities and data-processing agreements where required.
- Review UK GDPR and Data Protection Act obligations before commercial release.

## Device-service acceptable use

The platform must require providers and customers to act with lawful authority over the device and service request. Where risk warrants it, require ownership/authorization evidence and retain a minimal audit record with controlled access.

Prohibited categories include stolen-device handling, account takeover, unauthorized access, bypass of anti-theft/activation-lock/FRP or equivalent security controls, IMEI/serial alteration or cloning, fraudulent claims and unauthorized surveillance/interception.

Provide reporting, suspension and escalation processes for suspicious orders. Do not publish sensitive proof documents to the storefront or expose them to unrelated staff.

## Operational controls

- Admin audit trail for login, permission changes, catalogue edits, provider configuration, order changes, refunds, wallet adjustments, license actions and exports.
- Backups encrypted at rest and access restricted; periodically test restoration.
- Updates must be versioned, integrity checked and preceded by backup guidance.
- Provide a security contact and responsible disclosure process before public release.


## Identity and access control baseline

- Customer registration is public but always assigns only the `customer` role. Role names and permissions are never accepted from registration input.
- Staff and administrator accounts are provisioned or assigned by a privileged operator; public registration cannot create them.
- Authorization is permission-based and checked server-side on each protected route. The role-to-permission map is explicit and may be narrower than a role label suggests.
- Login attempts are rate-limited. Passwords are hashed using the configured Laravel hashing driver; the default is bcrypt with 12 rounds.
- Password reset uses expiring, hashed reset tokens and a generic response to avoid revealing whether an email is registered.
- Password reset increments a per-user session version and rotates the remember token. Authenticated routes reject sessions carrying an old version. Disabling an account also invalidates access on the next protected request.
- Session identifiers are regenerated after login/registration and invalidated on logout. CSRF protection is provided by the web middleware.
- The first administrator is created with the interactive `php artisan platform:admin:create` command. It requires a confirmed 16-character minimum password, runs once, and writes an audit event. Never ship default credentials.
- Authentication audit events deliberately omit passwords, reset tokens, session identifiers and raw request payloads.

Email delivery for password reset must be configured and tested before enabling public production registration. MFA for privileged accounts remains a hardening milestone and is not yet implemented.


## Catalogue provider and publication controls

- New providers are inactive and unverified by default.
- Only a privileged catalogue manager can record a human authorization review, including a verification reference and optional expiry date.
- Expired, disabled or unverified providers cannot publish services or remain publicly visible.
- The public listing and direct detail routes share the same publication scope.
- Every service offering requires customer authorization; the form does not accept a request to disable this requirement.
- Provider credentials and API secrets are not stored in provider/catalogue records.


## Payment data boundary

- Payment amounts are integer minor units; no floating-point arithmetic is used for ledger amounts.
- Captures must match their intent amount/currency. Refunds must reference a successful capture and cannot exceed its remaining refundable balance.
- Payment transaction records are append-only.
- Webhook idempotency uses provider + event ID and a SHA-256 payload hash. Raw webhook payloads are not stored.
- A concrete adapter must verify signatures, timestamps and replay windows before emitting a verified webhook object.
- No card data, CVV, bank credentials, provider secrets, private keys or wallet seed phrases are stored.
- No real payment provider is configured or enabled at this stage.


## Installation lock and notification privacy

- The installer writes a lock under storage/app/private, outside the public document root.
- The first-admin command records completion in the lock; no default credentials are shipped.
- Customer email notifications contain order reference, service name and customer-visible status only. Device make/model, customer notes, internal staff notes, passwords and payment data are excluded.
- Mail transport errors are logged but do not undo a committed order or status change.


## License signing keys

- Ed25519 private signing keys are stored only under protected non-public storage with restrictive file permissions.
- The keypair command never prints the private key and refuses to overwrite an existing key.
- Offline documents contain the signed payload and signature, not the private key or raw database license key.
- Customer installations need only the public verification-key registry.
- Offline validation cannot detect a later revocation or enforce installation counts; those require online activation or a signed installation-bound offline activation document.

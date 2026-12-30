# Software licensing

## Signed license foundation

The licensing subsystem uses Ed25519 signatures and a server-side private signing key.

Commands:

- \`php artisan platform:license:keypair\`
- \`php artisan platform:license:issue\`

The keypair command writes the private key under protected storage with restrictive permissions. The private key must never be committed, exposed through HTTP or copied to customer installations. The public verification-key registry is used to verify signed documents. Back up the private key encrypted and separately from the application server. Key rotation must use a new key ID and retain old public keys while valid documents still depend on them.

License issuance creates a random license key and displays it once. The database stores only its SHA-256 hash and a short prefix. It also stores the signed payload and signature. The offline license document is written under \`storage/app/private/licenses\`, outside the public web root.

The signed payload includes customer identity, plan code, feature codes, start/expiry dates, optional installation limit, issue timestamp and key ID. No price, billing period, default installation limit or trial policy is hard-coded.

## Offline document verification

The offline verifier checks payload structure, Ed25519 signature, start date and expiry date. It requires no external API or AI service.

Offline document verification does not query the central database. It cannot learn about a later revocation or enforce an installation limit. A signed activation receipt/revocation snapshot is a separate release requirement.

## Online activation foundation

The central licensing API currently provides:

- \`POST /api/v1/licenses/activate\`
- \`POST /api/v1/licenses/heartbeat\`
- \`POST /api/v1/licenses/deactivate\`

The endpoints are rate-limited. Activation validates the license key against its stored hash, checks active status and validity dates, and enforces the optional installation limit while holding a database row lock. A null installation limit means unlimited.

Each installation supplies a random application-generated installation identity (minimum 32 characters). The server stores only its SHA-256 hash; it does not request hardware serials, MAC addresses, IMEI, raw IP addresses or other hardware identifiers. This is a privacy-conscious application identity, not a tamper-proof hardware fingerprint; copying the installation's local identity and activation secret can clone an installation.

The activation secret is random, stored only as a SHA-256 hash and returned only on activation. Repeating activation for the same installation rotates the secret, allowing recovery if it is lost and invalidating the previous secret. Heartbeat and deactivation require the activation ID and secret. Deactivation releases an installation slot. Security events are audited without recording the secret or raw installation identity.

## Outstanding licensing work

- Signed activation receipts with a configurable offline grace policy.
- A signed revocation snapshot or documented online-only revocation guarantee.
- Administrative suspend/revoke and installation deactivation for controlled transfers are implemented in the current review branch. Reissue and customer self-service transfer remain outstanding.
- Key export/rotation tooling and deployment guidance for public verification keys.
- Concurrency tests against MySQL/MariaDB, not only SQLite feature tests.
- Final commercial choices: lifetime vs recurring terms, default installation limits, trial policy, grace duration and pricing.

No license failure may delete customer data or prevent backup/export. Do not treat license checks as a data hostage mechanism.


## Administrative controls (review branch)

The permission-protected administrator screen lists issued licences and active installation counts. Administrators with `licenses.manage` can suspend an active licence, permanently revoke a non-revoked licence, and deactivate an individual installation to release its slot for a customer transfer. Each action requires a reason and creates an audit event. Revocation also marks all active installations revoked. There is no reactivation or key-reissue action in this interface; these require a separate reviewed workflow. Revocation immediately blocks online heartbeat checks, but offline documents already copied to a customer system cannot learn about revocation until a signed revocation mechanism is implemented.

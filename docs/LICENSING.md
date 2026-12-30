# Software licensing

## Project licence

The project source is licensed under the **GNU Affero General Public License v3.0 or later** (`AGPL-3.0-or-later`). The complete, unmodified licence text is in the repository-root `LICENSE` file. The Composer package metadata uses the matching SPDX identifier.

AGPL is a copyleft licence. Among other requirements, section 13 addresses modified versions that users interact with remotely over a network. Anyone deploying, modifying, conveying or offering this software must review and comply with the full licence text; this summary does not replace it.

## Separate commercial licence

The copyright holder may separately offer a commercial licence by written agreement to customers who need terms different from the AGPL. The commercial licence is a separate permission, not a change to the rights already granted to recipients under the AGPL. No prices, subscription model, feature tiers, installation limits, support promises or trial terms are defined by this decision.

A commercial licence can cover only material for which the licensor has sufficient rights. Third-party components remain governed by their respective licences and notices.

## Contributor rights gate

Third-party contributors retain copyright unless they expressly agree otherwise. An AGPL contribution alone does not grant the project owner rights to relicense that contribution commercially. See [Contributor Rights](CONTRIBUTOR_RIGHTS.md).

A legally reviewed CLA or equivalent rights arrangement must be adopted before accepting third-party code contributions for the dual-licensing programme. Until then, do not merge external code contributions intended for commercial relicensing. Existing owner-authored code may be offered under both the AGPL and a separate commercial agreement only to the extent the owner controls the necessary rights.

## Existing signed licence subsystem

The application licensing subsystem is separate from the source-code licence described above. It uses Ed25519 signatures and a server-side private signing key.

Commands:

- `php artisan platform:license:keypair`
- `php artisan platform:license:issue`

The keypair command writes the private key under protected storage with restrictive permissions. The private key must never be committed, exposed through HTTP or copied to customer installations. The public verification-key registry is used to verify signed documents. Back up the private key encrypted and separately from the application server. Key rotation must use a new key ID and retain old public keys while valid documents still depend on them.

License issuance creates a random licence key and displays it once. The database stores only its SHA-256 hash and a short prefix. The signed payload and signature are stored. The offline licence document is written under `storage/app/private/licenses`, outside the public web root.

The signed payload includes customer identity, plan code, feature codes, start/expiry dates, optional installation limit, issue timestamp and key ID. No price, billing period, default installation limit or trial policy is hard-coded.

## Offline document verification

The offline verifier checks payload structure, Ed25519 signature, start date and expiry date. It requires no external API or AI service.

Offline document verification does not query the central database. It cannot enforce installation limits. Activation returns a signed receipt, and the operator can export a signed revocation snapshot. An offline client must verify both documents with public keys only, reject expired documents, and reject a snapshot generated before the receipt's activation time. A revocation made after the latest snapshot can remain unknown offline until a fresh snapshot is delivered; this exposure is bounded by the configured snapshot TTL, not eliminated.

## Online activation foundation

The central licensing API currently provides:

- `POST /api/v1/licenses/activate`
- `POST /api/v1/licenses/heartbeat`
- `POST /api/v1/licenses/deactivate`

The endpoints are rate-limited. Activation validates the licence key against its stored hash, checks active status and validity dates, and enforces the optional installation limit while holding a database row lock. A null installation limit means unlimited.

Each installation supplies a random application-generated installation identity (minimum 32 characters). The server stores only its SHA-256 hash; it does not request hardware serials, MAC addresses, IMEI, raw IP addresses or other hardware identifiers. This is a privacy-conscious application identity, not a tamper-proof hardware fingerprint; copying the installation's local identity and activation secret can clone an installation.

The activation secret is random, stored only as a SHA-256 hash and returned only on activation. Repeating activation for the same installation rotates the secret, allowing recovery if it is lost and invalidating the previous secret. Heartbeat and deactivation require the activation ID and secret. Deactivation releases an installation slot. Security events are audited without recording the secret or raw installation identity.

## Signed activation receipts and revocation snapshots

The activation API returns a signed `activation_receipt` alongside the one-time activation token. The receipt binds the licence ID, activation ID, plan/features, activation timestamp and licence expiry. Its `offline_valid_until` is the earlier of the licence expiry and the configured grace deadline.

Set `LICENSE_OFFLINE_GRACE_HOURS` only after choosing an explicit grace policy. If unset or non-positive, receipts are still signed for audit/transport but are not valid for offline grace verification.

Run `php artisan platform:license:revocations:export` to write a signed snapshot containing revoked and suspended licence IDs to protected storage. Set `LICENSE_REVOCATION_SNAPSHOT_TTL_HOURS` before exporting; without a positive value, the command fails closed. Configure `LICENSE_REVOCATION_SNAPSHOT_PATH` only to a protected path outside the public web root. Distribute the exported snapshot to offline clients through an authenticated update channel.

The verifier requires a valid receipt, a valid signed snapshot, an unexpired receipt and snapshot, a snapshot generated no earlier than the receipt activation, and absence of the licence ID from the snapshot. A new revocation may remain unknown to disconnected clients until they receive a newer signed snapshot. Snapshot TTL bounds freshness, but does not provide instantaneous offline revocation.

The platform provides signed activation receipts, signed revocation-snapshot export and server-side document validation. A customer application must still implement secure public-key-only verification, authenticated snapshot delivery/refresh and clock-tamper handling before claiming production offline enforcement.

## Remaining licensing work

- Customer client integration for public-key-only receipt/snapshot verification and secure snapshot refresh.
- Key export/rotation/recovery tooling and deployment guidance for public verification keys.
- Concurrency tests against MySQL/MariaDB, not only SQLite feature tests.
- Final commercial choices: lifetime vs recurring terms, default installation limits, trial policy, grace duration and pricing.
- Reissue and customer self-service transfer workflows.
- Legal review and adoption of the CLA and separate commercial agreement.

No licence failure may delete customer data or prevent backup/export. Do not treat licence checks as a data-hostage mechanism.

## Administrative controls

The permission-protected administrator screen lists issued licences and active installation counts. Administrators with `licenses.manage` can suspend an active licence, permanently revoke a non-revoked licence, and deactivate an individual installation to release its slot for a customer transfer. Each action requires a reason and creates an audit event. Revocation also marks all active installations revoked. There is no reactivation or key-reissue action in this interface; these require a separate reviewed workflow. Revocation immediately blocks online heartbeat checks. Offline clients learn of revocations only when they receive a newer signed snapshot.

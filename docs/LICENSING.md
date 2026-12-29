# Software licensing foundation

## Current capability

The first licensing milestone supports Ed25519 keypair generation, license issuance from the CLI, one-time raw license-key display, hashed key storage and offline signature/expiry verification.

There is not yet an online activation endpoint, activation-limit enforcement, remote revocation check, admin issuance UI or automated key rotation.

## Key management

Run:

- php artisan platform:license:keypair
- php artisan platform:license:issue

The keypair command stores the private signing key under storage/app/private with restrictive permissions and writes a public-key registry beside it. The private key is never printed by the command and must never be committed, uploaded to customer installations or exposed through HTTP.

Back up the private signing key encrypted and separately from the application server. Loss of the private key prevents issuing new licenses under that key ID. Rotation must use a new key ID and retain old public keys so existing offline licenses remain verifiable.

## Issuance

The issue command creates a random license key and displays it once. The database stores only its SHA-256 hash and a short prefix, not the raw key. It also stores a signed payload and signature. The offline license document is written under storage/app/private/licenses, not the public web root.

The payload includes customer identity, plan code, feature codes, start/expiry dates, optional installation limit, issue timestamp and key ID. No price, billing period or device count is hard-coded.

## Offline verification

The offline verifier checks:
- Required payload structure.
- Ed25519 signature against the local public-key registry.
- Start date and expiry date.

It requires no external API or AI service. It does not query the central database and therefore cannot learn about a later revocation or enforce an installation count. Those controls require the future online activation/revocation workflow or a separately signed installation-bound offline activation document.

## Decisions still open

Lifetime vs recurring licensing, default installation limits, trial/grace policy, pricing and whether online activation is optional or mandatory remain product-owner decisions. No subscription or wallet billing is enabled by this milestone.

License failure must never delete customer data or prevent data export and backup.

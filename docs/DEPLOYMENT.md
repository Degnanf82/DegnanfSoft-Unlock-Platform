# Deployment targets

The product must be installable on both compatible PHP shared hosting and a VPS/private server using the same application release.

## Selected runtime baseline

- Laravel 13.
- PHP 8.3 minimum; use a newer security-supported PHP branch where the host supports it.
- MySQL 8.0 baseline; migration smoke tests currently pass on MySQL 8.0 and MariaDB 11.4.
- Composer dependencies are resolved in CI. A committed lock file is still required before release packaging.
- The production server does not need Node, Docker, Redis or a persistent worker.
- The web server must expose only the `public/` directory.

Do not promise compatibility with every shared host. CI database containers do not replace testing a real cPanel/Plesk account or VPS.

## Shared hosting requirements

- PHP 8.3+ and the required Laravel PHP extensions (including cURL, DOM, Fileinfo, Mbstring, OpenSSL, PDO, Session and XML).
- PHP web SAPI and CLI versions both verified.
- MySQL/MariaDB database and credentials.
- HTTPS certificate.
- Ability to point the domain document root to the application's public directory, or a tested safe layout for hosts that cannot.
- Writable storage/cache directories outside public web root.
- Cron support recommended for scheduled tasks; core web requests must not depend on a continuously running worker.
- Outbound network access for configured mail/payment/Telegram providers.

If the host cannot keep application files, Composer dependencies, environment secrets and writable storage outside public web access, do not install until a safe documented layout is available.

## VPS / private server

- Supported Linux distribution.
- Nginx or Apache with PHP-FPM.
- MySQL 8.0 or a tested compatible MariaDB release.
- TLS certificate and firewall.
- Dedicated non-root application user.
- Cron for scheduled tasks.
- Backups stored separately from the live server.
- Optional Docker profile may be provided later, but must not be mandatory.

## Installer requirements

The installer should:
1. Check runtime and required extensions.
2. Verify writable non-public storage paths.
3. Validate database connectivity.
4. Generate a secure application key/secret.
5. Run versioned migrations.
6. Create the first administrator securely.
7. Write protected configuration without exposing secrets.
8. Disable or lock the installer after success.
9. Run a post-install health check.

Never ship default production credentials or leave setup endpoints enabled after installation.

## Updates and recovery

- Back up database and uploaded files before upgrade.
- Apply ordered, versioned migrations.
- Fail safely and provide actionable logs.
- Do not overwrite customer configuration or uploaded files.
- Document rollback limitations where schema changes are not reversible.
- Test restore on a clean installation before each major release.

## Certification status

The automated migration smoke tests pass on MySQL 8.0 and MariaDB 11.4. No external shared-hosting provider or VPS has yet been certified. Certification requires an actual deployment test covering web/CLI PHP, extensions, document root, permissions, database connectivity, outbound HTTPS, uploads, cron and backup/restore.


## First installation commands

After uploading the application outside the public web root and configuring the environment file:

1. Configure a real HTTPS APP_URL, generate APP_KEY and set APP_DEBUG=false.
2. Configure a real SMTP transport and sender address.
3. Confirm the web server document root points to the application's public/ directory (this must be checked in cPanel/Plesk or the VPS web-server configuration; the CLI cannot inspect the hosting panel).
4. Run the server preflight: php artisan platform:check.
5. Run the one-time database installer: php artisan platform:install.
6. Provision the first administrator interactively: php artisan platform:admin:create.
7. Verify mail delivery with php artisan platform:mail:test recipient@example.com and explicitly confirm the send prompt.
8. Confirm the installation lock exists at storage/app/private/install.lock and is not reachable through the web server.

The installer runs outstanding migrations and writes a one-time lock only after successful preflight and migration. The first-admin command records its provisioning timestamp in that lock. Re-running installation is blocked. If installation is interrupted, inspect the database and lock state before attempting recovery; do not delete the lock casually.

## Email behavior

Order receipt and customer-visible status emails are sent synchronously after the database operation. Mail errors are logged and do not roll back an order or status change. Internal staff notes are never included in customer emails. Production SMTP must be tested before relying on notifications.

## Backup and restore

- Store backups outside the public web root and preferably off-server.
- Include database and non-public uploaded files; exclude .env, keys and runtime logs from any package shared outside the trusted operations team.
- Encrypt backups at rest and restrict access to the smallest possible operator group.
- Test restores into an isolated clean database before upgrades.
- The application does not yet ship an automated backup/restore command; use the hosting provider's supported backup tooling until that release milestone is implemented.

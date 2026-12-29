# Deployment targets

The product must be installable on both compatible PHP shared hosting and a VPS/private server using the same application release.

## Compatibility policy

Exact minimum versions will be selected after the Phase 0 compatibility spike. Target PHP 8.3+ and MySQL 8 / a tested MariaDB equivalent, but always verify that the chosen framework and dependencies remain security-supported at release time.

Do not promise compatibility with every shared host. Publish a tested matrix of PHP extensions, database versions, HTTPS, cron, filesystem permissions and Composer/build requirements.

## Shared hosting requirements

- PHP version supported by the application.
- Required PHP extensions documented and checked by installer.
- MySQL/MariaDB database and credentials.
- HTTPS certificate.
- Ability to point the domain document root to the application's public directory, or a documented safe layout for hosts that cannot.
- Writable storage/cache directories outside public web root.
- Cron support recommended for scheduled tasks.
- Outbound network access for configured mail/payment/Telegram providers.

If the host cannot keep application files outside the public web root, do not install until a safe documented layout is available.

## VPS / private server

- Supported Linux distribution.
- Nginx or Apache with PHP-FPM.
- MySQL/MariaDB.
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

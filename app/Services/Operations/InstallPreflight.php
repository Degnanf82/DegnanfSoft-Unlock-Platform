<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\DB;

class InstallPreflight
{
    public function checks(): array
    {
        $requiredExtensions = [
            'ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash',
            'mbstring', 'openssl', 'pcre', 'pdo', 'session', 'sodium', 'tokenizer', 'xml',
        ];
        $missingExtensions = array_values(array_filter(
            $requiredExtensions,
            fn (string $extension): bool => ! extension_loaded($extension),
        ));

        try {
            DB::connection()->getPdo();
            $databaseAvailable = true;
        } catch (\Throwable) {
            $databaseAvailable = false;
        }

        $appUrlScheme = parse_url((string) config('app.url'), PHP_URL_SCHEME);
        $mailer = (string) config('mail.default');
        $mailFrom = (string) config('mail.from.address');
        $mailHost = (string) config('mail.mailers.smtp.host');
        $mailReady = ! in_array($mailer, ['log', 'array', ''], true)
            && filter_var($mailFrom, FILTER_VALIDATE_EMAIL) !== false
            && ! str_ends_with($mailFrom, '.invalid')
            && ($mailer !== 'smtp' || ($mailHost !== '' && $mailHost !== 'mail.example.com'));
        $lockPath = (string) config('platform.install_lock_path');

        return [
            'php_version' => [
                'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
                'detail' => PHP_VERSION,
            ],
            'php_extensions' => [
                'ok' => $missingExtensions === [],
                'detail' => $missingExtensions === [] ? 'All required extensions are loaded.' : 'Missing: '.implode(', ', $missingExtensions),
            ],
            'application_key' => [
                'ok' => is_string(config('app.key')) && trim((string) config('app.key')) !== '',
                'detail' => filled(config('app.key')) ? 'Configured.' : 'Missing; generate an application key before installation.',
            ],
            'debug_disabled' => [
                'ok' => config('app.debug') === false,
                'detail' => config('app.debug') === false ? 'Debug mode is disabled.' : 'APP_DEBUG must be false for installation.',
            ],
            'https_app_url' => [
                'ok' => $appUrlScheme === 'https',
                'detail' => $appUrlScheme === 'https' ? 'HTTPS application URL configured.' : 'APP_URL must use HTTPS.',
            ],
            'mail_transport' => [
                'ok' => $mailReady,
                'detail' => $mailReady ? 'A non-placeholder mail transport is configured.' : 'Configure a real mail transport and sender address before production installation.',
            ],
            'writable_runtime_directories' => [
                'ok' => is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')),
                'detail' => is_writable(storage_path()) && is_writable(base_path('bootstrap/cache'))
                    ? 'Storage and bootstrap cache are writable.'
                    : 'Storage and bootstrap/cache must be writable.',
            ],
            'public_directory_separation' => [
                'ok' => is_dir(public_path()) && realpath(public_path()) !== realpath(base_path()),
                'detail' => 'public/ is separate from the project root; verify the hosting panel document root points to public/.',
            ],
            'database_connection' => [
                'ok' => $databaseAvailable,
                'detail' => $databaseAvailable ? 'Database connection available.' : 'Database connection failed; verify DB settings.',
            ],
            'installation_lock' => [
                'ok' => ! is_file($lockPath),
                'detail' => ! is_file($lockPath) ? 'No installation lock exists.' : 'Installation is already locked.',
            ],
        ];
    }

    public function failedChecks(): array
    {
        return array_keys(array_filter(
            $this->checks(),
            fn (array $check): bool => ! $check['ok'],
        ));
    }
}

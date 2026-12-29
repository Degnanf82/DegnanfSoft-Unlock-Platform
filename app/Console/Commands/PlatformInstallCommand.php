<?php

namespace App\Console\Commands;

use App\Services\Operations\InstallPreflight;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class PlatformInstallCommand extends Command
{
    protected $signature = 'platform:install';

    protected $description = 'Run installation preflight, database migrations and create a one-time installation lock';

    public function handle(InstallPreflight $preflight): int
    {
        $checks = $preflight->checks();
        $failed = array_filter($checks, fn (array $check): bool => ! $check['ok']);

        if ($failed !== []) {
            $this->error('Installation preflight failed. Run php artisan platform:check for details.');

            return self::FAILURE;
        }

        if (! $this->confirm('Run all outstanding database migrations now?')) {
            $this->warn('Installation cancelled. No changes were made.');

            return self::FAILURE;
        }

        $exitCode = Artisan::call('migrate', ['--force' => true]);
        $this->output->write(Artisan::output());

        if ($exitCode !== self::SUCCESS) {
            $this->error('Database migrations failed. No installation lock was written.');

            return self::FAILURE;
        }

        $lockPath = (string) config('platform.install_lock_path');
        File::ensureDirectoryExists(dirname($lockPath), 0700, true);

        $lock = [
            'installed_at' => now()->toIso8601String(),
            'first_admin_provisioned_at' => null,
            'installation_version' => '1',
        ];

        $handle = @fopen($lockPath, 'x');

        if ($handle === false) {
            $this->error('Migrations completed but the installation lock could not be created. Another installer may have completed concurrently; verify the lock before retrying.');

            return self::FAILURE;
        }

        $contents = json_encode($lock, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $written = fwrite($handle, $contents);
        fflush($handle);
        fclose($handle);

        if ($written === false || $written !== strlen($contents)) {
            @unlink($lockPath);
            $this->error('Migrations completed but the installation lock could not be written.');

            return self::FAILURE;
        }

        @chmod($lockPath, 0600);
        $this->info('Installation migrations completed and setup lock created.');
        $this->line('Next: run php artisan platform:admin:create once to provision the first administrator.');

        return self::SUCCESS;
    }
}

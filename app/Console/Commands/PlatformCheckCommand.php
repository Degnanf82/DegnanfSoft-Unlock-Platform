<?php

namespace App\Console\Commands;

use App\Services\Operations\InstallPreflight;
use Illuminate\Console\Command;

class PlatformCheckCommand extends Command
{
    protected $signature = 'platform:check';

    protected $description = 'Check whether this server meets the platform installation requirements';

    public function handle(InstallPreflight $preflight): int
    {
        $checks = $preflight->checks();

        foreach ($checks as $name => $check) {
            $status = $check['ok'] ? '<info>PASS</info>' : '<error>FAIL</error>';
            $this->line($status.' '.$name.' — '.$check['detail']);
        }

        $failed = count(array_filter($checks, fn (array $check): bool => ! $check['ok']));

        $this->newLine();
        $this->info(count($checks) - $failed.' of '.count($checks).' checks passed.');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}

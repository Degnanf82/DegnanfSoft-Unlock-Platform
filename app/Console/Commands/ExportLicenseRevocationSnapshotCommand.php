<?php

namespace App\Console\Commands;

use App\Enums\LicenseStatus;
use App\Models\SoftwareLicense;
use App\Services\Licensing\LicenseOfflineDocumentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportLicenseRevocationSnapshotCommand extends Command
{
    protected $signature = 'platform:license:revocations:export';

    protected $description = 'Export a signed offline revocation snapshot';

    public function handle(LicenseOfflineDocumentService $documents): int
    {
        try {
            $snapshot = $documents->createRevocationSnapshot(
                SoftwareLicense::query()
                    ->whereIn('status', [LicenseStatus::Revoked, LicenseStatus::Suspended])
                    ->pluck('license_id')
                    ->all(),
            );
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Revocation snapshot was not generated. Check signing keys and explicit snapshot TTL configuration.');

            return self::FAILURE;
        }

        $path = (string) config('licensing.revocation_snapshot_path');
        File::ensureDirectoryExists(dirname($path), 0700, true);

        if (file_put_contents($path, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            $this->error('Could not write the revocation snapshot to protected storage.');

            return self::FAILURE;
        }

        @chmod($path, 0600);
        $this->info('Signed revocation snapshot exported.');
        $this->line('Path: '.$path);
        $this->line('Revoked licences included: '.count($snapshot['payload']['revoked_license_ids']));
        $this->warn('Distribute the snapshot securely. Offline clients must reject expired snapshots.');

        return self::SUCCESS;
    }
}

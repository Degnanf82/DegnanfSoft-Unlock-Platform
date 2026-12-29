<?php

namespace App\Console\Commands;

use App\Services\Licensing\LicenseIssuer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class IssueSoftwareLicenseCommand extends Command
{
    protected $signature = 'platform:license:issue';

    protected $description = 'Issue a signed software license and display its key once';

    public function handle(LicenseIssuer $issuer): int
    {
        $customerName = trim((string) $this->ask('Customer name'));
        $customerEmail = mb_strtolower(trim((string) $this->ask('Customer email')));
        $planCode = trim((string) $this->ask('Plan code'));
        $startsAt = trim((string) $this->ask('Start date (YYYY-MM-DD)', now()->toDateString()));
        $expiresAt = trim((string) $this->ask('Expiry date (YYYY-MM-DD, blank for no expiry)', ''));
        $maxInstallations = trim((string) $this->ask('Maximum installations (blank means unlimited)', ''));
        $featuresInput = trim((string) $this->ask('Feature codes separated by commas', ''));

        try {
            $issued = $issuer->issue([
                'customer_name' => $customerName,
                'customer_email' => $customerEmail,
                'plan_code' => $planCode,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt !== '' ? $expiresAt : null,
                'max_installations' => $maxInstallations !== '' ? $maxInstallations : null,
                'features' => $featuresInput === '' ? [] : array_map('trim', explode(',', $featuresInput)),
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('License issuance failed. Check the input and protected signing-key configuration.');

            return self::FAILURE;
        }

        $directory = storage_path('app/private/licenses');
        File::ensureDirectoryExists($directory, 0700, true);
        $documentPath = $directory.'/'.$issued->license->license_id.'.json';
        $contents = json_encode($issued->offlineDocument, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if (file_put_contents($documentPath, $contents, LOCK_EX) === false) {
            $this->error('License record was created, but the offline document could not be written. Re-export it from the stored signed payload.');

            return self::FAILURE;
        }
        @chmod($documentPath, 0600);

        $this->newLine();
        $this->info('License issued.');
        $this->line('License ID: '.$issued->license->license_id);
        $this->line('License key (shown once): '.$issued->rawLicenseKey);
        $this->line('Offline license document: '.$documentPath);
        $this->warn('Deliver the key securely. The raw key is not stored in the database.');

        return self::SUCCESS;
    }
}

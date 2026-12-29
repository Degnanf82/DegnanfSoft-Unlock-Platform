<?php

namespace App\Data\Licensing;

use App\Models\SoftwareLicense;

final readonly class IssuedLicense
{
    public function __construct(
        public SoftwareLicense $license,
        public string $rawLicenseKey,
        public array $offlineDocument,
    ) {
    }
}

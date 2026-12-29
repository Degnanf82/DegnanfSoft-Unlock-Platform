<?php

namespace App\Models;

use App\Enums\LicenseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoftwareLicense extends Model
{
    protected $fillable = [
        'license_id',
        'license_key_hash',
        'key_prefix',
        'customer_name',
        'customer_email',
        'plan_code',
        'status',
        'starts_at',
        'expires_at',
        'max_installations',
        'features',
        'signed_payload',
        'signature',
        'key_id',
        'issued_at',
        'revoked_at',
        'revocation_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => LicenseStatus::class,
            'starts_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'max_installations' => 'integer',
            'features' => 'array',
            'signed_payload' => 'array',
            'issued_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function isCurrentlyValid(): bool
    {
        return $this->status === LicenseStatus::Active
            && $this->starts_at->lessThanOrEqualTo(now())
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}

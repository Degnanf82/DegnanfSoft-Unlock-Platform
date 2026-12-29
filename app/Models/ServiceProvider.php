<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceProvider extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'contact_email',
        'is_active',
        'authorization_verified_at',
        'authorization_expires_at',
        'verification_reference',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'authorization_verified_at' => 'immutable_datetime',
            'authorization_expires_at' => 'immutable_datetime',
        ];
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(ServiceOffering::class);
    }

    public function isAuthorizedForPublication(): bool
    {
        return $this->is_active
            && $this->authorization_verified_at !== null
            && ($this->authorization_expires_at === null || $this->authorization_expires_at->isFuture());
    }
}

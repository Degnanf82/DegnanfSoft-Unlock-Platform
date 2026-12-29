<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOffering extends Model
{
    protected $fillable = [
        'service_category_id',
        'service_provider_id',
        'created_by',
        'updated_by',
        'name',
        'slug',
        'description',
        'price',
        'currency',
        'turnaround_min_hours',
        'turnaround_max_hours',
        'requires_customer_authorization',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'requires_customer_authorization' => 'boolean',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ServiceProvider::class, 'service_provider_id');
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('requires_customer_authorization', true)
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->whereHas('provider', function (Builder $provider): void {
                $provider->where('is_active', true)
                    ->whereNotNull('authorization_verified_at')
                    ->where(function (Builder $expiry): void {
                        $expiry->whereNull('authorization_expires_at')
                            ->orWhere('authorization_expires_at', '>', now());
                    });
            });
    }
}

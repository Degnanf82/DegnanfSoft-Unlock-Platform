<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_id',
        'service_offering_id',
        'service_provider_id',
        'service_name_snapshot',
        'provider_name_snapshot',
        'price_snapshot',
        'currency_snapshot',
        'status',
        'device_make',
        'device_model',
        'customer_notes',
        'authorized_by_owner',
        'authorization_statement_version',
        'authorized_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'price_snapshot' => 'decimal:2',
            'authorized_by_owner' => 'boolean',
            'authorized_at' => 'immutable_datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(ServiceOffering::class, 'service_offering_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ServiceProvider::class, 'service_provider_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }
}

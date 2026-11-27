<?php

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    protected $fillable = [
        'code', 'vessel_name', 'delivery_type', 'lines', 'subtotal_cents',
        'delivery_cents', 'total_cents', 'status', 'expires_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'delivery_type' => DeliveryType::class,
            'status' => QuoteStatus::class,
            'lines' => 'array',
            'subtotal_cents' => 'integer',
            'delivery_cents' => 'integer',
            'total_cents' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** Оплаченная заявка не истекает. */
    public function isExpired(): bool
    {
        return $this->status === QuoteStatus::Draft && $this->expires_at->isPast();
    }
}

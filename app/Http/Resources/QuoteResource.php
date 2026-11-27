<?php

namespace App\Http\Resources;

use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Quote */
class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'short_url' => url("/q/{$this->code}"),
            'vessel_name' => $this->vessel_name,
            'delivery_type' => $this->delivery_type,
            'lines' => $this->lines,
            'subtotal_cents' => $this->subtotal_cents,
            'delivery_cents' => $this->delivery_cents,
            'total_cents' => $this->total_cents,
            'status' => $this->status,
            'expires_at' => $this->expires_at->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}

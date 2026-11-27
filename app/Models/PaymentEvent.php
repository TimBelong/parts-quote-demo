<?php

namespace App\Models;

use App\Enums\PaymentOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentEvent extends Model
{
    protected $fillable = ['event_id', 'quote_id', 'amount_cents', 'outcome', 'processed_at'];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'outcome' => PaymentOutcome::class,
            'processed_at' => 'datetime',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}

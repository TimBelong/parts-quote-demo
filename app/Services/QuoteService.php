<?php

namespace App\Services;

use App\Enums\DeliveryType;
use App\Enums\QuoteStatus;
use App\Models\Quote;
use Illuminate\Support\Str;

class QuoteService
{
    public function __construct(private QuoteCalculator $calculator) {}

    /**
     * Черновик хранит снимок цен: изменение каталога не меняет уже отправленную клиенту сумму.
     *
     * @param  list<array{part_id:int, quantity:int}>  $items
     */
    public function createDraft(array $items, DeliveryType $delivery, string $vesselName): Quote
    {
        $calculation = $this->calculator->calculate($items, $delivery);

        return Quote::create([
            // 12 случайных символов: ссылку нельзя угадать перебором. Уникальность гарантирует индекс.
            'code' => Str::random(12),
            'vessel_name' => $vesselName,
            'delivery_type' => $delivery,
            'lines' => $calculation->lines,
            'subtotal_cents' => $calculation->subtotalCents,
            'delivery_cents' => $calculation->deliveryCents,
            'total_cents' => $calculation->totalCents(),
            'status' => QuoteStatus::Draft,
            'expires_at' => now()->addDays(config('quotes.ttl_days')),
        ]);
    }
}

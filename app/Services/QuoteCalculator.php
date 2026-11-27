<?php

namespace App\Services;

use App\DTO\QuoteCalculation;
use App\Enums\DeliveryType;
use App\Models\Part;

class QuoteCalculator
{
    /**
     * Цены берутся только из базы: клиент передаёт лишь id и количество.
     *
     * @param  list<array{part_id:int, quantity:int}>  $items
     */
    public function calculate(array $items, DeliveryType $delivery): QuoteCalculation
    {
        $parts = Part::query()->findMany(array_column($items, 'part_id'))->keyBy('id');

        $lines = [];
        $subtotal = 0;
        $weight = 0;

        foreach ($items as $item) {
            $part = $parts->get($item['part_id']) ?? throw new \InvalidArgumentException("Unknown part {$item['part_id']}");
            $quantity = (int) $item['quantity'];
            $lineTotal = $part->price_cents * $quantity;

            $lines[] = [
                'part_id' => $part->id,
                'sku' => $part->sku,
                'name' => $part->name,
                'quantity' => $quantity,
                'unit_price_cents' => $part->price_cents,
                'line_total_cents' => $lineTotal,
            ];

            $subtotal += $lineTotal;
            $weight += $part->weight_grams * $quantity;
        }

        return new QuoteCalculation($lines, $subtotal, $delivery->costFor($weight));
    }
}

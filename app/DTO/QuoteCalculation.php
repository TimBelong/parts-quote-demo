<?php

namespace App\DTO;

final readonly class QuoteCalculation
{
    /**
     * @param  list<array{part_id:int, sku:string, name:string, quantity:int, unit_price_cents:int, line_total_cents:int}>  $lines
     */
    public function __construct(
        public array $lines,
        public int $subtotalCents,
        public int $deliveryCents,
    ) {}

    public function totalCents(): int
    {
        return $this->subtotalCents + $this->deliveryCents;
    }

    public function toArray(): array
    {
        return [
            'lines' => $this->lines,
            'subtotal_cents' => $this->subtotalCents,
            'delivery_cents' => $this->deliveryCents,
            'total_cents' => $this->totalCents(),
        ];
    }
}

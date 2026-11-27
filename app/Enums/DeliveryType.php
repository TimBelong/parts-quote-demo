<?php

namespace App\Enums;

/** Тарифы доставки. Все суммы в центах. */
enum DeliveryType: string
{
    case Standard = 'standard';
    case Express = 'express';

    public function baseCents(): int
    {
        return match ($this) {
            self::Standard => 2500,
            self::Express => 6000,
        };
    }

    public function perKgCents(): int
    {
        return match ($this) {
            self::Standard => 400,
            self::Express => 900,
        };
    }

    /** Неполный килограмм оплачивается как полный. */
    public function costFor(int $weightGrams): int
    {
        return $this->baseCents() + intdiv($weightGrams + 999, 1000) * $this->perKgCents();
    }
}

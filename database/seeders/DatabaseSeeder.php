<?php

namespace Database\Seeders;

use App\Models\Part;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Вымышленный каталог. Повторный запуск не создаёт дублей. */
    public function run(): void
    {
        $parts = [
            ['sku' => 'FLT-001', 'name' => 'Топливный фильтр', 'price_cents' => 4500, 'weight_grams' => 600],
            ['sku' => 'PMP-014', 'name' => 'Крыльчатка насоса забортной воды', 'price_cents' => 12900, 'weight_grams' => 350],
            ['sku' => 'GSK-203', 'name' => 'Комплект прокладок головки цилиндра', 'price_cents' => 31000, 'weight_grams' => 2200],
            ['sku' => 'INJ-077', 'name' => 'Распылитель форсунки', 'price_cents' => 18750, 'weight_grams' => 150],
            ['sku' => 'BRG-310', 'name' => 'Вкладыш подшипника', 'price_cents' => 9800, 'weight_grams' => 1400],
        ];

        foreach ($parts as $part) {
            Part::updateOrCreate(['sku' => $part['sku']], $part);
        }
    }
}

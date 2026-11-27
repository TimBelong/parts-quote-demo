<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Part extends Model
{
    protected $fillable = ['sku', 'name', 'price_cents', 'weight_grams'];

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'weight_grams' => 'integer'];
    }
}

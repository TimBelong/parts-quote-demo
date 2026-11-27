<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Part;

class PartController extends Controller
{
    public function index()
    {
        return ['data' => Part::query()->orderBy('name')->get(['id', 'sku', 'name', 'price_cents'])];
    }
}

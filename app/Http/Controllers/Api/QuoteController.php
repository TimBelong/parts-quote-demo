<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateQuoteRequest;
use App\Http\Requests\StoreQuoteRequest;
use App\Http\Resources\QuoteResource;
use App\Models\Quote;
use App\Services\QuoteCalculator;
use App\Services\QuoteService;

class QuoteController extends Controller
{
    public function calculate(CalculateQuoteRequest $request, QuoteCalculator $calculator)
    {
        $calculation = $calculator->calculate($request->validated('items'), $request->delivery());

        return ['data' => $calculation->toArray()];
    }

    public function store(StoreQuoteRequest $request, QuoteService $quotes)
    {
        $quote = $quotes->createDraft(
            $request->validated('items'),
            $request->delivery(),
            $request->validated('vessel_name'),
        );

        return QuoteResource::make($quote)->response()->setStatusCode(201);
    }

    public function show(Quote $quote)
    {
        abort_if($quote->isExpired(), 410, 'Срок действия ссылки истёк.');

        return QuoteResource::make($quote);
    }
}

<?php

namespace App\Http\Requests;

class StoreQuoteRequest extends CalculateQuoteRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'vessel_name' => ['required', 'string', 'max:120'],
        ];
    }
}

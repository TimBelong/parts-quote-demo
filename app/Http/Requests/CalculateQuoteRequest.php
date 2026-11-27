<?php

namespace App\Http\Requests;

use App\Enums\DeliveryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalculateQuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'delivery_type' => ['required', Rule::enum(DeliveryType::class)],
            'items' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'items.*.part_id' => ['required', 'integer', 'distinct', 'exists:parts,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function delivery(): DeliveryType
    {
        return DeliveryType::from($this->validated('delivery_type'));
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentCallbackRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'string', 'max:100'],
            'quote_code' => ['required', 'string', 'exists:quotes,code'],
            'amount_cents' => ['required', 'integer', 'min:1'],
        ];
    }
}

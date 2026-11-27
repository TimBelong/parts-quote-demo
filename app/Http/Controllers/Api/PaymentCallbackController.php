<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCallbackRequest;
use App\Jobs\ProcessPaymentEvent;
use App\Models\PaymentEvent;
use App\Models\Quote;
use Illuminate\Http\JsonResponse;

class PaymentCallbackController extends Controller
{
    /** Только фиксирует событие и ставит задачу: провайдер быстро получает ответ. */
    public function __invoke(PaymentCallbackRequest $request): JsonResponse
    {
        $quote = Quote::where('code', $request->validated('quote_code'))->firstOrFail();

        $event = PaymentEvent::createOrFirst(
            ['event_id' => $request->validated('event_id')],
            ['quote_id' => $quote->id, 'amount_cents' => $request->validated('amount_cents')],
        );

        // Если прошлая постановка в очередь не удалась, повторный callback поставит задачу снова.
        // Повторный запуск безопасен: задача идемпотентна.
        if ($event->processed_at === null) {
            ProcessPaymentEvent::dispatch($event->id);
        }

        return response()->json(['status' => 'accepted'], 202);
    }
}

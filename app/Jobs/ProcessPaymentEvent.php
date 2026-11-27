<?php

namespace App\Jobs;

use App\Enums\PaymentOutcome;
use App\Enums\QuoteStatus;
use App\Models\PaymentEvent;
use App\Models\Quote;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessPaymentEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $paymentEventId) {}

    /** @return list<int> секунды между повторами */
    public function backoff(): array
    {
        return [10, 30, 60, 300];
    }

    public function handle(): void
    {
        DB::transaction(function () {
            // Блокировки строк защищают от двух воркеров, обрабатывающих одну оплату.
            $event = PaymentEvent::query()->lockForUpdate()->findOrFail($this->paymentEventId);

            if ($event->processed_at !== null) {
                return;
            }

            $quote = Quote::query()->lockForUpdate()->findOrFail($event->quote_id);

            $outcome = match (true) {
                $quote->status === QuoteStatus::Paid => PaymentOutcome::AlreadyPaid,
                $event->amount_cents !== $quote->total_cents => PaymentOutcome::AmountMismatch,
                default => PaymentOutcome::Paid,
            };

            // Деньги уже списаны провайдером, поэтому оплата принимается и после истечения черновика.
            if ($outcome === PaymentOutcome::Paid) {
                $quote->update(['status' => QuoteStatus::Paid, 'paid_at' => now()]);
            } else {
                Log::warning('Payment needs manual review', [
                    'event_id' => $event->event_id,
                    'outcome' => $outcome->value,
                ]);
            }

            $event->update(['outcome' => $outcome, 'processed_at' => now()]);
        });
    }
}

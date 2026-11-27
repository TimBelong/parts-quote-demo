<?php

namespace App\Console\Commands;

use App\Models\Quote;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SimulatePayment extends Command
{
    protected $signature = 'demo:pay {code : Код заявки из короткой ссылки}';

    protected $description = 'Отправить подписанный callback об оплате, как это сделал бы провайдер (только local)';

    public function handle(): int
    {
        if (! app()->isLocal()) {
            $this->error('Команда доступна только в local-окружении.');

            return self::FAILURE;
        }

        $quote = Quote::where('code', $this->argument('code'))->first();

        if (! $quote) {
            $this->error('Заявка не найдена.');

            return self::FAILURE;
        }

        $body = json_encode([
            'event_id' => (string) Str::uuid(),
            'quote_code' => $quote->code,
            'amount_cents' => $quote->total_cents,
        ]);

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'X-Signature' => hash_hmac('sha256', $body, (string) config('payments.webhook_secret')),
        ])->withBody($body, 'application/json')
            ->post(rtrim(config('app.url'), '/').'/api/payments/callback');

        $this->line($response->status().' '.$response->body());

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}

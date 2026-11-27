<?php

namespace Tests\Feature;

use App\Enums\DeliveryType;
use App\Enums\PaymentOutcome;
use App\Enums\QuoteStatus;
use App\Jobs\ProcessPaymentEvent;
use App\Models\Part;
use App\Models\PaymentEvent;
use App\Models\Quote;
use App\Services\QuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentCallbackTest extends TestCase
{
    use RefreshDatabase;

    private Quote $quote;

    protected function setUp(): void
    {
        parent::setUp();

        config(['payments.webhook_secret' => 'test-secret']);

        $part = Part::create(['sku' => 'T-1', 'name' => 'Фильтр', 'price_cents' => 1000, 'weight_grams' => 600]);

        $this->quote = app(QuoteService::class)->createDraft(
            [['part_id' => $part->id, 'quantity' => 1]], DeliveryType::Standard, 'Northern Star',
        );
    }

    private function sendCallback(array $overrides = [], ?string $signature = null, string $secret = 'test-secret'): TestResponse
    {
        $body = json_encode([
            'event_id' => 'evt-1',
            'quote_code' => $this->quote->code,
            'amount_cents' => $this->quote->total_cents,
            ...$overrides,
        ]);

        return $this->call('POST', '/api/payments/callback', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, $secret),
        ], content: $body);
    }

    public function test_signed_callback_marks_quote_paid(): void
    {
        $this->sendCallback()->assertAccepted();

        $this->assertSame(QuoteStatus::Paid, $this->quote->refresh()->status);
        $this->assertNotNull($this->quote->paid_at);
    }

    public function test_wrong_signature_changes_nothing(): void
    {
        $this->sendCallback(signature: 'forged')->assertUnauthorized();

        $this->assertDatabaseCount('payment_events', 0);
        $this->assertSame(QuoteStatus::Draft, $this->quote->refresh()->status);
    }

    public function test_empty_secret_rejects_everything(): void
    {
        config(['payments.webhook_secret' => '']);

        $this->sendCallback(secret: '')->assertUnauthorized();
    }

    public function test_repeated_event_is_processed_once(): void
    {
        $this->sendCallback()->assertAccepted();
        $paidAt = $this->quote->refresh()->paid_at;

        $this->travel(1)->hours();
        $this->sendCallback()->assertAccepted();

        $this->assertDatabaseCount('payment_events', 1);
        $this->assertEquals($paidAt, $this->quote->refresh()->paid_at);
    }

    public function test_second_payment_for_paid_quote_is_flagged(): void
    {
        $this->sendCallback()->assertAccepted();
        $this->sendCallback(['event_id' => 'evt-2'])->assertAccepted();

        $this->assertSame(PaymentOutcome::AlreadyPaid, PaymentEvent::firstWhere('event_id', 'evt-2')->outcome);
    }

    public function test_wrong_amount_does_not_pay_quote(): void
    {
        $this->sendCallback(['amount_cents' => 1])->assertAccepted();

        $this->assertSame(QuoteStatus::Draft, $this->quote->refresh()->status);
        $this->assertSame(PaymentOutcome::AmountMismatch, PaymentEvent::sole()->outcome);
    }

    public function test_callback_only_queues_the_work(): void
    {
        Queue::fake();

        $this->sendCallback()->assertAccepted();

        Queue::assertPushed(ProcessPaymentEvent::class, 1);
        $this->assertSame(QuoteStatus::Draft, $this->quote->refresh()->status);
    }
}

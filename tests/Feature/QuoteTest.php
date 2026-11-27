<?php

namespace Tests\Feature;

use App\Models\Part;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteTest extends TestCase
{
    use RefreshDatabase;

    private Part $part;

    protected function setUp(): void
    {
        parent::setUp();

        $this->part = Part::create(['sku' => 'T-1', 'name' => 'Фильтр', 'price_cents' => 1000, 'weight_grams' => 600]);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'vessel_name' => 'Northern Star',
            'delivery_type' => 'standard',
            'items' => [['part_id' => $this->part->id, 'quantity' => 2]],
            ...$overrides,
        ];
    }

    public function test_calculation_uses_catalog_prices_and_ignores_client_prices(): void
    {
        $payload = $this->payload(['items' => [['part_id' => $this->part->id, 'quantity' => 2, 'unit_price_cents' => 1]]]);

        $this->postJson('/api/quotes/calculate', $payload)
            ->assertOk()
            ->assertJsonPath('data.subtotal_cents', 2000)
            ->assertJsonPath('data.delivery_cents', 3300)
            ->assertJsonPath('data.total_cents', 5300);

        $this->assertDatabaseCount('quotes', 0);
    }

    public function test_invalid_items_are_rejected(): void
    {
        $this->postJson('/api/quotes', $this->payload(['items' => [
            ['part_id' => $this->part->id, 'quantity' => 0],
            ['part_id' => $this->part->id, 'quantity' => 1],
            ['part_id' => 999, 'quantity' => 1],
        ]]))->assertUnprocessable()->assertJsonValidationErrors([
            'items.0.quantity', 'items.0.part_id', 'items.1.part_id', 'items.2.part_id',
        ]);
    }

    public function test_draft_gets_short_link_and_keeps_price_snapshot(): void
    {
        $code = $this->postJson('/api/quotes', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->json('data.code');

        $this->part->update(['price_cents' => 9999]);

        $this->getJson("/api/quotes/{$code}")
            ->assertOk()
            ->assertJsonPath('data.total_cents', 5300)
            ->assertJsonPath('data.short_url', url("/q/{$code}"));
    }

    public function test_expired_draft_is_gone(): void
    {
        $code = $this->postJson('/api/quotes', $this->payload())->json('data.code');

        $this->travel(8)->days();

        $this->getJson("/api/quotes/{$code}")->assertStatus(410);
    }

    public function test_unknown_code_is_not_found(): void
    {
        $this->getJson('/api/quotes/AAAAAAAAAAAA')->assertNotFound();
    }
}

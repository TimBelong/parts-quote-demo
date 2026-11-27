<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('weight_grams');
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('vessel_name', 120);
            $table->string('delivery_type', 20);
            $table->json('lines');
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('delivery_cents');
            $table->unsignedBigInteger('total_cents');
            $table->string('status', 20);
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            // Уникальный индекс - основа идемпотентности: повторный callback не создаст вторую запись.
            $table->string('event_id', 100)->unique();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('outcome', 30)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('parts');
    }
};

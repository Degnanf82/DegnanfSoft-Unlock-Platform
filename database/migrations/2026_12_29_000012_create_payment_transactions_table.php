<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_intent_id')->constrained()->restrictOnDelete();
            $table->string('provider', 80);
            $table->string('provider_transaction_id', 190)->nullable();
            $table->string('type', 24);
            $table->string('status', 24);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('provider_reference', 190)->nullable();
            $table->timestamp('occurred_at');
            $table->unique(['provider', 'provider_transaction_id']);
            $table->index(['payment_intent_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_provider_id')->constrained()->restrictOnDelete();
            $table->string('service_name_snapshot', 160);
            $table->string('provider_name_snapshot', 160);
            $table->decimal('price_snapshot', 12, 2);
            $table->char('currency_snapshot', 3);
            $table->string('status', 24)->default('submitted');
            $table->string('device_make', 80)->nullable();
            $table->string('device_model', 120)->nullable();
            $table->text('customer_notes')->nullable();
            $table->boolean('authorized_by_owner')->default(false);
            $table->string('authorization_statement_version', 80);
            $table->timestamp('authorized_at');
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

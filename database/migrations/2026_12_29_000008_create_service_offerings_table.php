<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_offerings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_provider_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->text('description');
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('GBP');
            $table->unsignedSmallInteger('turnaround_min_hours')->nullable();
            $table->unsignedSmallInteger('turnaround_max_hours')->nullable();
            $table->boolean('requires_customer_authorization')->default(true);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'service_category_id']);
            $table->index(['status', 'service_provider_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_offerings');
    }
};

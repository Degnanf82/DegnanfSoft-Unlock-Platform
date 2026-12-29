<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('contact_email')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('authorization_verified_at')->nullable();
            $table->timestamp('authorization_expires_at')->nullable();
            $table->string('verification_reference', 190)->nullable();
            $table->timestamps();
            $table->index(['is_active', 'authorization_verified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_providers');
    }
};

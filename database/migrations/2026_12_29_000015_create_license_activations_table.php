<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('license_activations', function (Blueprint $table): void {
            $table->id();
            $table->string('activation_id', 26)->unique();
            $table->foreignId('software_license_id')->constrained('software_licenses')->restrictOnDelete();
            $table->char('installation_fingerprint_hash', 64);
            $table->string('installation_name', 120)->nullable();
            $table->char('activation_secret_hash', 64);
            $table->string('status', 20)->default('active');
            $table->timestamp('activated_at');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();

            $table->unique(['software_license_id', 'installation_fingerprint_hash'], 'license_activations_license_fingerprint_unique');
            $table->index(['software_license_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_activations');
    }
};

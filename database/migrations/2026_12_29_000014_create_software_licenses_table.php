<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('software_licenses', function (Blueprint $table): void {
            $table->id();
            $table->string('license_id', 26)->unique();
            $table->char('license_key_hash', 64)->unique();
            $table->string('key_prefix', 16);
            $table->string('customer_name', 160);
            $table->string('customer_email');
            $table->string('plan_code', 80);
            $table->string('status', 20)->default('active');
            $table->timestamp('starts_at');
            $table->timestamp('expires_at')->nullable();
            $table->unsignedSmallInteger('max_installations')->nullable();
            $table->json('features');
            $table->json('signed_payload');
            $table->text('signature');
            $table->string('key_id', 80);
            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['customer_email', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('software_licenses');
    }
};

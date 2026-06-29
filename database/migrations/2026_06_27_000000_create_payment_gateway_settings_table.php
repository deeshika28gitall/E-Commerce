<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateway_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 40)->unique();
            $table->string('mode', 20)->default('test');
            $table->boolean('is_enabled')->default(false);
            $table->string('status', 20)->default('inactive');
            $table->string('public_key')->nullable();
            $table->longText('secret_key')->nullable();
            $table->longText('webhook_secret')->nullable();
            $table->string('currency', 10)->default('INR');
            $table->json('extra_data')->nullable();
            $table->timestamps();

            $table->index(['provider', 'is_enabled', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_settings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('default_method')->default('flat_rate');
            $table->decimal('flat_rate', 10, 2)->default(0);
            $table->boolean('free_shipping_enabled')->default(false);
            $table->decimal('free_shipping_minimum_order', 10, 2)->nullable();
            $table->boolean('local_delivery_enabled')->default(false);
            $table->boolean('store_pickup_enabled')->default(false);
            $table->string('currency', 3)->default('INR');
            $table->unsignedSmallInteger('estimated_delivery_days')->default(5);
            $table->boolean('shipping_tax_included')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->index(['is_enabled', 'default_method']);
        });

        Schema::create('courier_integrations', function (Blueprint $table): void {
            $table->id();
            $table->string('provider')->unique();
            $table->string('name');
            $table->boolean('is_enabled')->default(false);
            $table->string('api_base_url')->nullable();
            $table->text('api_key')->nullable();
            $table->text('api_secret')->nullable();
            $table->string('client_id')->nullable();
            $table->text('client_secret')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->string('environment')->default('test');
            $table->timestamps();

            $table->index(['is_enabled', 'environment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_integrations');
        Schema::dropIfExists('shipping_settings');
    }
};

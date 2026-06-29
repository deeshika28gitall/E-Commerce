<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('request_type', 20);
            $table->string('status', 40)->default('requested');
            $table->string('reason');
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('refund_method')->nullable();
            $table->decimal('refund_amount', 12, 2)->nullable();
            $table->foreignId('pickup_address_id')->nullable()->constrained('addresses')->nullOnDelete();
            $table->date('pickup_date')->nullable();
            $table->string('courier_name')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url', 500)->nullable();
            $table->string('return_shipment_id')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['order_id', 'status']);
            $table->index(['request_type', 'status']);
        });

        Schema::create('return_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('sku')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('item_price', 12, 2);
            $table->string('reason');
            $table->text('condition_note')->nullable();
            $table->foreignId('exchange_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('exchange_size')->nullable();
            $table->string('exchange_color')->nullable();
            $table->string('image_path')->nullable();
            $table->string('status', 40)->default('requested');
            $table->timestamps();

            $table->index(['order_item_id', 'status']);
            $table->index(['return_request_id', 'status']);
        });

        Schema::create('return_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained()->cascadeOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('note')->nullable();
            $table->string('changed_by_type', 20);
            $table->foreignId('changed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['return_request_id', 'created_at']);
            $table->index(['new_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_status_histories');
        Schema::dropIfExists('return_request_items');
        Schema::dropIfExists('return_requests');
    }
};

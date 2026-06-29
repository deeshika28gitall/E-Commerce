<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 40);
            $table->string('event_id')->nullable();
            $table->string('event_type', 120)->nullable();
            $table->string('payload_hash', 64);
            $table->string('status', 40)->default('received');
            $table->json('payload')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id'], 'payment_events_provider_event_unique');
            $table->unique(['provider', 'payload_hash'], 'payment_events_provider_hash_unique');
            $table->index(['payment_id', 'created_at']);
            $table->index(['order_id', 'created_at']);
            $table->index(['provider', 'event_type']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('payment_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('INR');
            $table->string('refund_reference')->nullable();
            $table->string('status', 40)->default('completed');
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'created_at']);
            $table->index(['order_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');
        Schema::dropIfExists('payment_events');
    }
};

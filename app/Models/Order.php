<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PACKED = 'packed';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const SHIPPING_PENDING = 'pending';
    public const SHIPPING_PACKED = 'packed';
    public const SHIPPING_READY_FOR_PICKUP = 'ready_for_pickup';
    public const SHIPPING_SHIPPED = 'shipped';
    public const SHIPPING_IN_TRANSIT = 'in_transit';
    public const SHIPPING_OUT_FOR_DELIVERY = 'out_for_delivery';
    public const SHIPPING_DELIVERED = 'delivered';
    public const SHIPPING_CANCELLED = 'cancelled';
    public const SHIPPING_RETURNED = 'returned';
    public const SHIPPING_FAILED_DELIVERY = 'failed_delivery';

    protected $fillable = [
        'order_number',
        'user_id',
        'address_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'subtotal',
        'discount_amount',
        'coupon_code',
        'coupon_offer_id',
        'shipping_amount',
        'tax_amount',
        'total_amount',
        'payment_status',
        'stock_deducted',
        'stock_restored',
        'stock_deducted_at',
        'stock_restored_at',
        'payment_provider',
        'transaction_id',
        'paid_at',
        'order_status',
        'courier_name',
        'tracking_number',
        'tracking_url',
        'shipment_id',
        'shipping_status',
        'shipping_notes',
        'estimated_delivery_date',
        'actual_delivery_date',
        'notes',
        'admin_notes',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'stock_deducted' => 'boolean',
            'stock_restored' => 'boolean',
            'stock_deducted_at' => 'datetime',
            'stock_restored_at' => 'datetime',
            'estimated_delivery_date' => 'date',
            'actual_delivery_date' => 'date',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function couponOffer(): BelongsTo
    {
        return $this->belongsTo(CouponOffer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function shippingHistories(): HasMany
    {
        return $this->hasMany(OrderShippingHistory::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(OrderCancellation::class);
    }

    public function latestCancellation()
    {
        return $this->hasOne(OrderCancellation::class)->latestOfMany();
    }

    public function scopeForCustomer(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_PROCESSING => 'Processing',
            self::STATUS_PACKED => 'Packed',
            self::STATUS_SHIPPED => 'Shipped',
            self::STATUS_OUT_FOR_DELIVERY => 'Out for Delivery',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    public static function shippingStatuses(): array
    {
        return [
            self::SHIPPING_PENDING => 'Pending',
            self::SHIPPING_PACKED => 'Packed',
            self::SHIPPING_READY_FOR_PICKUP => 'Ready for Pickup',
            self::SHIPPING_SHIPPED => 'Shipped',
            self::SHIPPING_IN_TRANSIT => 'In Transit',
            self::SHIPPING_OUT_FOR_DELIVERY => 'Out for Delivery',
            self::SHIPPING_DELIVERED => 'Delivered',
            self::SHIPPING_CANCELLED => 'Cancelled',
            self::SHIPPING_RETURNED => 'Returned',
            self::SHIPPING_FAILED_DELIVERY => 'Failed Delivery',
        ];
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->order_status] ?? ucfirst(str_replace('_', ' ', (string) $this->order_status));
    }

    public function shippingStatusLabel(): string
    {
        return self::shippingStatuses()[$this->shipping_status] ?? ucfirst(str_replace('_', ' ', (string) $this->shipping_status));
    }

    public function canBeCancelled(): bool
    {
        return ! in_array($this->order_status, [self::STATUS_CANCELLED, self::STATUS_DELIVERED, self::STATUS_COMPLETED], true)
            && ! in_array($this->shipping_status, [self::SHIPPING_DELIVERED, self::SHIPPING_RETURNED, self::SHIPPING_CANCELLED], true);
    }

    public function requiresCancellationApproval(): bool
    {
        return in_array($this->order_status, [self::STATUS_PACKED, self::STATUS_SHIPPED, self::STATUS_OUT_FOR_DELIVERY], true)
            || in_array($this->shipping_status, [
                self::SHIPPING_PACKED,
                self::SHIPPING_READY_FOR_PICKUP,
                self::SHIPPING_SHIPPED,
                self::SHIPPING_IN_TRANSIT,
                self::SHIPPING_OUT_FOR_DELIVERY,
            ], true);
    }

    public function activeCancellation(): ?OrderCancellation
    {
        return $this->cancellations
            ->whereIn('status', [OrderCancellation::STATUS_REQUESTED, OrderCancellation::STATUS_PENDING_APPROVAL])
            ->sortByDesc('created_at')
            ->first();
    }

    public function isDelivered(): bool
    {
        return in_array($this->order_status, [self::STATUS_DELIVERED, self::STATUS_COMPLETED], true);
    }

    public function timelineSteps(): array
    {
        $currentIndex = $this->shippingTimelineIndex();
        $isCancelled = in_array($this->shipping_status, [self::SHIPPING_CANCELLED, self::SHIPPING_RETURNED, self::SHIPPING_FAILED_DELIVERY], true)
            || $this->order_status === self::STATUS_CANCELLED;

        return collect([
            ['key' => 'placed', 'label' => 'Order Placed'],
            ['key' => self::SHIPPING_PACKED, 'label' => 'Packed'],
            ['key' => self::SHIPPING_SHIPPED, 'label' => 'Shipped'],
            ['key' => self::SHIPPING_IN_TRANSIT, 'label' => 'In Transit'],
            ['key' => self::SHIPPING_OUT_FOR_DELIVERY, 'label' => 'Out for Delivery'],
            ['key' => self::SHIPPING_DELIVERED, 'label' => 'Delivered'],
        ])->values()->map(fn (array $step, int $index) => $step + [
            'is_complete' => ! $isCancelled && $index <= $currentIndex,
            'is_current' => ! $isCancelled && $index === $currentIndex,
        ])->all();
    }

    public function shippingTimelineIndex(): int
    {
        $status = $this->shipping_status ?: self::SHIPPING_PENDING;

        return [
            self::SHIPPING_PENDING => 0,
            self::SHIPPING_PACKED => 1,
            self::SHIPPING_READY_FOR_PICKUP => 1,
            self::SHIPPING_SHIPPED => 2,
            self::SHIPPING_IN_TRANSIT => 3,
            self::SHIPPING_OUT_FOR_DELIVERY => 4,
            self::SHIPPING_DELIVERED => 5,
        ][$status] ?? 0;
    }

    public function historyForTimeline(): Collection
    {
        return $this->shippingHistories->sortBy('created_at')->values();
    }
}

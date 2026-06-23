<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'shipping_amount',
        'tax_amount',
        'total_amount',
        'payment_status',
        'order_status',
        'courier_name',
        'tracking_number',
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

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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

    public function statusLabel(): string
    {
        return self::statuses()[$this->order_status] ?? ucfirst(str_replace('_', ' ', (string) $this->order_status));
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->order_status, [self::STATUS_PENDING, self::STATUS_PROCESSING], true);
    }

    public function isDelivered(): bool
    {
        return in_array($this->order_status, [self::STATUS_DELIVERED, self::STATUS_COMPLETED], true);
    }

    public function timelineSteps(): array
    {
        $statusOrder = [
            self::STATUS_PENDING => 0,
            self::STATUS_PROCESSING => 2,
            self::STATUS_PACKED => 3,
            self::STATUS_SHIPPED => 4,
            self::STATUS_OUT_FOR_DELIVERY => 5,
            self::STATUS_DELIVERED => 6,
            self::STATUS_COMPLETED => 6,
        ];
        $currentIndex = $statusOrder[$this->order_status] ?? 0;
        $isCancelled = $this->order_status === self::STATUS_CANCELLED;
        $paymentConfirmed = ! in_array($this->payment_status, ['cod_pending', 'pending', 'failed'], true);

        return [
            ['key' => 'placed', 'label' => 'Order Placed', 'is_complete' => true, 'is_current' => $currentIndex === 0 && ! $isCancelled],
            ['key' => 'payment', 'label' => 'Payment Confirmed', 'is_complete' => $paymentConfirmed || $currentIndex >= 2, 'is_current' => $currentIndex === 1 && ! $isCancelled],
            ['key' => 'processing', 'label' => 'Processing', 'is_complete' => $currentIndex >= 2, 'is_current' => $currentIndex === 2 && ! $isCancelled],
            ['key' => 'packed', 'label' => 'Packed', 'is_complete' => $currentIndex >= 3, 'is_current' => $currentIndex === 3 && ! $isCancelled],
            ['key' => 'shipped', 'label' => 'Shipped', 'is_complete' => $currentIndex >= 4, 'is_current' => $currentIndex === 4 && ! $isCancelled],
            ['key' => 'out_for_delivery', 'label' => 'Out For Delivery', 'is_complete' => $currentIndex >= 5, 'is_current' => $currentIndex === 5 && ! $isCancelled],
            ['key' => 'delivered', 'label' => 'Delivered', 'is_complete' => $currentIndex >= 6, 'is_current' => $currentIndex === 6 && ! $isCancelled],
        ];
    }
}

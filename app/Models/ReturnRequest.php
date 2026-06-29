<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnRequest extends Model
{
    public const TYPE_RETURN = 'return';
    public const TYPE_EXCHANGE = 'exchange';

    public const STATUS_REQUESTED = 'requested';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PICKUP_SCHEDULED = 'pickup_scheduled';
    public const STATUS_PICKED_UP = 'picked_up';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_QUALITY_CHECKED = 'quality_checked';
    public const STATUS_REFUND_INITIATED = 'refund_initiated';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_EXCHANGE_PROCESSING = 'exchange_processing';
    public const STATUS_EXCHANGE_SHIPPED = 'exchange_shipped';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'return_number',
        'order_id',
        'user_id',
        'request_type',
        'status',
        'reason',
        'customer_note',
        'admin_note',
        'refund_method',
        'refund_amount',
        'pickup_address_id',
        'pickup_date',
        'courier_name',
        'tracking_number',
        'tracking_url',
        'return_shipment_id',
        'rejection_reason',
        'requested_at',
        'approved_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'refund_amount' => 'decimal:2',
            'pickup_date' => 'date',
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pickupAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'pickup_address_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnRequestItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ReturnStatusHistory::class);
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_REQUESTED => 'Requested',
            self::STATUS_UNDER_REVIEW => 'Under Review',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_PICKUP_SCHEDULED => 'Pickup Scheduled',
            self::STATUS_PICKED_UP => 'Picked Up',
            self::STATUS_RECEIVED => 'Received',
            self::STATUS_QUALITY_CHECKED => 'Quality Checked',
            self::STATUS_REFUND_INITIATED => 'Refund Initiated',
            self::STATUS_REFUNDED => 'Refunded',
            self::STATUS_EXCHANGE_PROCESSING => 'Exchange Processing',
            self::STATUS_EXCHANGE_SHIPPED => 'Exchange Shipped',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function canCustomerCancel(): bool
    {
        return in_array($this->status, [self::STATUS_REQUESTED, self::STATUS_UNDER_REVIEW], true);
    }
}

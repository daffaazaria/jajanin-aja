<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'restaurant_id',
        'order_number',
        'buyer_name',
        'buyer_email',
        'notes',
        'coupon_code',
        'discount',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
        'estimated_pickup_at',
        'pickup_slot_id',
        'status',
        'payment_status',
        'subtotal',
        'total',
        'paid_at',
        'midtrans_order_id',
        'midtrans_redirect_url',
        'midtrans_transaction_id',
        'payment_type',
        'fraud_status',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'discount' => 'decimal:2',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'estimated_pickup_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)->orderBy('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(RestaurantReview::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('id');
    }

    public function refundRequest(): HasOne
    {
        return $this->hasOne(RefundRequest::class);
    }

    public function chatReads(): HasMany
    {
        return $this->hasMany(OrderChatRead::class);
    }

    public function chatTypings(): HasMany
    {
        return $this->hasMany(OrderChatTyping::class);
    }

    public function couponUsage(): HasOne
    {
        return $this->hasOne(CouponUsage::class);
    }

    public function pickupSlot(): BelongsTo
    {
        return $this->belongsTo(PickupSlot::class);
    }
}

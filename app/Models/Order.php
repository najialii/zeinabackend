<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tenant_id',
        'order_number',
        'total_amount',
        'subtotal_amount',
        'shipping_cost',
        'discount_amount',
        'promo_code_id',
        'promo_code',
        'status',
        'delivery_type',
        'payment_method',
        'payment_status',
        'tracking_number',
        'tracking_carrier',
        'admin_notes',
        'status_updated_at',
        'shipping_name',
        'shipping_email',
        'shipping_phone',
        'shipping_address',
        'shipping_city',
        'shipping_state',
        'shipping_postal_code',
        'shipping_country',
        'delivery_zone_id',
        'estimated_delivery_days',
        'gift_box_id',
        'is_gift',
        'recipient_name',
        'recipient_phone',
        'recipient_address',
        'gift_message',
        'sender_name',
        'delivery_person_id',
        'assigned_at',
        'delivered_at',
        'delivery_notes',
        'delivery_latitude',
        'delivery_longitude',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'is_gift' => 'boolean',
        'assigned_at' => 'datetime',
        'delivered_at' => 'datetime',
        'delivery_latitude' => 'decimal:8',
        'delivery_longitude' => 'decimal:8',
        'estimated_delivery_days' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function giftBox(): BelongsTo
    {
        return $this->belongsTo(GiftBox::class);
    }

    public function deliveryPerson(): BelongsTo
    {
        return $this->belongsTo(DeliveryPerson::class);
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function promoCodeUsage()
    {
        return $this->hasOne(PromoCodeUsage::class);
    }

    // Query Scopes for ORM automation
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    public function scopeShipped($query)
    {
        return $query->where('status', 'shipped');
    }

    public function scopeDelivered($query)
    {
        return $query->where('status', 'delivered');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeByStatus($query, $status)
    {
        if ($status && $status !== 'all') {
            return $query->where('status', $status);
        }
        return $query;
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function scopeSearch($query, $search)
    {
        if ($search) {
            return $query->where(function($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('shipping_name', 'like', "%{$search}%")
                  ->orWhere('shipping_email', 'like', "%{$search}%")
                  ->orWhere('shipping_phone', 'like', "%{$search}%");
            });
        }
        return $query;
    }

    public function scopeWithTracking($query)
    {
        return $query->whereNotNull('tracking_number');
    }

    public function scopeWithoutTracking($query)
    {
        return $query->whereNull('tracking_number');
    }

    public function scopeShippingOrders($query)
    {
        return $query->where('delivery_type', 'shipping');
    }

    public function scopeDeliveryOrders($query)
    {
        return $query->where('delivery_type', 'delivery');
    }

    public function scopeByDeliveryType($query, $type)
    {
        if ($type && in_array($type, ['shipping', 'delivery'])) {
            return $query->where('delivery_type', $type);
        }
        return $query;
    }

    // Helper methods
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isShipped(): bool
    {
        return $this->status === 'shipped';
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'processing']);
    }

    public function hasTracking(): bool
    {
        return !empty($this->tracking_number);
    }

    public function isShippingOrder(): bool
    {
        return $this->delivery_type === 'shipping';
    }

    public function isDeliveryOrder(): bool
    {
        return $this->delivery_type === 'delivery';
    }

    // Auto-update status_updated_at when status changes
    public function setStatusAttribute($value)
    {
        if (isset($this->attributes['status']) && $this->attributes['status'] !== $value) {
            $this->attributes['status_updated_at'] = now();
        }
        $this->attributes['status'] = $value;
    }
}

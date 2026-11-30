<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\StockMovement;
use App\Models\OrderStatusHistory;
use App\Models\OrderItem;
use App\Models\User;
use Str;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'user_id', 'customer_name', 'customer_phone',
        'subtotal', 'discount_type', 'discount_value', 'discount_amount',
        'tax_amount', 'total',
        'payment_method', 'payment_status', 'amount_paid',
        'status', 'stock_restored', 'notes',
        'completed_at', 'cancelled_at',
    ];

protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'stock_restored' => 'boolean',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    // العلاقات
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class); // الكاشير
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // توليد رقم الطلب تلقائياً
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_number ??= 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        });
    }

}
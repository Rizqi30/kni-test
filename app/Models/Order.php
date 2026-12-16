<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'invoice_no',
        'customer_id',
        'status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'grand_total',
        'refunded_amount',
        'max_refundable',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function remainingRefundable(): int
    {
        return max(0, $this->max_refundable - $this->refunded_amount);
    }
}

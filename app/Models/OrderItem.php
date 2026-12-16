<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'warehouse_id',
        'product_id',
        'unit_price',
        'qty_ordered',
        'qty_shipped',
        'qty_cancelled',
        'qty_refunded',
        'allocated_discount',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function qtyUnshipped(): int
    {
        return max(0, $this->qty_ordered - $this->qty_shipped - $this->qty_cancelled);
    }

    public function qtyRefundable(): int
    {
        return max(0, $this->qty_shipped - $this->qty_refunded);
    }
}

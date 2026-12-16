<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;

class DiscountAllocationService
{
    /**
     * Hitung nominal refund untuk item tertentu.
     */
    public function calculateItemRefundAmount(Order $order, OrderItem $item, int $refundQty): int
    {
        $grossAmount = $item->unit_price * $refundQty;
        $proportionalDiscount = (int) round($item->allocated_discount * ($refundQty / $item->qty_ordered));

        return max(0, $grossAmount - $proportionalDiscount);
    }
}

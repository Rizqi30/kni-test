<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;

class DiscountAllocationService
{
    /**
     * Hitung nominal refund untuk item tertentu (termasuk diskon proporsional dan PPN 11%).
     */
    public function calculateItemRefundAmount(Order $order, OrderItem $item, int $refundQty): int
    {
        if ($refundQty <= 0 || $item->qty_ordered <= 0) {
            return 0;
        }

        $grossAmount = $item->unit_price * $refundQty;
        $proportionalDiscount = (int) round($item->allocated_discount * ($refundQty / $item->qty_ordered));
        $netAmount = max(0, $grossAmount - $proportionalDiscount);

        $taxAmount = $order->tax_amount > 0 ? (int) round($netAmount * 0.11) : 0;

        return $netAmount + $taxAmount;
    }

    /**
     * Pastikan total refund tidak melebihi sisa refundable order,
     * dan serap selisih pembulatan jika seluruh item sudah di-refund.
     */
    public function adjustToRemainingRefundable(Order $order, int $totalRefund, bool $allItemsFullyRefunded = false): int
    {
        $remaining = $order->remainingRefundable();

        if ($allItemsFullyRefunded) {
            return $remaining;
        }

        return min($totalRefund, $remaining);
    }
}

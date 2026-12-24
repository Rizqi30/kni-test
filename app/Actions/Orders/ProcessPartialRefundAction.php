<?php

namespace App\Actions\Orders;

use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\WarehouseStock;
use App\Services\CreditLedgerService;
use App\Services\DiscountAllocationService;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProcessPartialRefundAction
{
    public function __construct(
        private readonly DiscountAllocationService $discountService,
        private readonly CreditLedgerService $creditLedgerService,
    ) {}

    /**
     * Proses partial refund untuk item yang sudah dikirim.
     *
     * @param  array<int, array{order_item_id: int, qty: int}>  $items
     */
    public function execute(Order $order, array $items, ?string $idempotencyKey = null, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $items, $idempotencyKey, $userId): Order {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existingKey = IdempotencyKey::where('key', $idempotencyKey)
                    ->where('endpoint', 'orders.refund')
                    ->lockForUpdate()
                    ->first();

                if ($existingKey !== null) {
                    return $order->fresh(['customer', 'items.product', 'items.warehouse']);
                }
            }

            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            $totalRefund = 0;

            $validatedItems = [];

            foreach ($items as $entry) {
                $item = OrderItem::where('order_id', $lockedOrder->id)
                    ->where('id', $entry['order_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $qty = (int) $entry['qty'];

                if ($qty <= 0 || $qty > $item->qtyRefundable()) {
                    throw new DomainException("Invalid refund qty for item #{$item->id}.");
                }

                $validatedItems[] = ['item' => $item, 'qty' => $qty];
            }

            // Urutkan berdasarkan warehouse_id dan product_id ascending untuk mencegah deadlock.
            usort($validatedItems, static function (array $a, array $b): int {
                return [$a['item']->warehouse_id, $a['item']->product_id]
                    <=> [$b['item']->warehouse_id, $b['item']->product_id];
            });

            foreach ($validatedItems as $entry) {
                $item = $entry['item'];
                $qty = $entry['qty'];

                $stock = WarehouseStock::where('warehouse_id', $item->warehouse_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stock->increment('stock_quarantine', $qty);

                $item->qty_refunded += $qty;
                $item->save();

                $totalRefund += $this->discountService->calculateItemRefundAmount($lockedOrder, $item, $qty);
            }

            $allItemsFullyRefunded = ! $lockedOrder->items()
                ->whereRaw('qty_shipped - qty_refunded > 0')
                ->exists();

            $totalRefund = $this->discountService->adjustToRemainingRefundable(
                $lockedOrder,
                $totalRefund,
                $allItemsFullyRefunded,
            );

            $lockedOrder->refunded_amount += $totalRefund;
            $lockedOrder->save();

            $this->creditLedgerService->credit(
                customer: $lockedOrder->customer,
                amount: $totalRefund,
                reference: $lockedOrder,
                notes: "Partial refund for {$lockedOrder->invoice_no}",
                userId: $userId,
            );

            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                IdempotencyKey::create([
                    'key' => $idempotencyKey,
                    'endpoint' => 'orders.refund',
                    'response_status' => 200,
                    'response_body' => [
                        'order_id' => $lockedOrder->id,
                        'refunded_amount' => $lockedOrder->refunded_amount,
                    ],
                    'created_at' => now(),
                ]);
            }

            return $lockedOrder->fresh(['customer', 'items.product', 'items.warehouse']);
        });
    }
}

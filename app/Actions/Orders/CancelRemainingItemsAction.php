<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\WarehouseStock;
use App\Services\CreditLedgerService;
use App\Services\DiscountAllocationService;
use App\Services\OrderStateMachine;
use DomainException;
use Illuminate\Support\Facades\DB;

class CancelRemainingItemsAction
{
    public function __construct(
        private readonly OrderStateMachine $stateMachine,
        private readonly DiscountAllocationService $discountService,
        private readonly CreditLedgerService $creditLedgerService,
    ) {}

    /**
     * Batalkan sisa item yang belum dikirim pada order berstatus partially_shipped.
     */
    public function execute(Order $order, ?string $idempotencyKey = null, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $idempotencyKey, $userId): Order {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existingKey = IdempotencyKey::where('key', $idempotencyKey)
                    ->where('endpoint', 'orders.cancel-remaining')
                    ->lockForUpdate()
                    ->first();

                if ($existingKey !== null) {
                    return $order->fresh(['customer', 'items.product', 'items.warehouse']);
                }
            }

            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::PARTIALLY_SHIPPED) {
                throw new DomainException(
                    "Order #{$lockedOrder->id} must be in partially_shipped status to cancel remaining items."
                );
            }

            $items = OrderItem::where('order_id', $lockedOrder->id)
                ->whereRaw('qty_ordered - qty_shipped - qty_cancelled > 0')
                ->lockForUpdate()
                ->get()
                ->all();

            if ($items === []) {
                throw new DomainException("No unshipped items remaining for order #{$lockedOrder->id}.");
            }

            // Urutkan berdasarkan warehouse_id dan product_id ascending untuk mencegah deadlock.
            usort($items, static function (OrderItem $a, OrderItem $b): int {
                return [$a->warehouse_id, $a->product_id]
                    <=> [$b->warehouse_id, $b->product_id];
            });

            $totalCreditRestore = 0;

            foreach ($items as $item) {
                $unshippedQty = $item->qty_ordered - $item->qty_shipped - $item->qty_cancelled;

                if ($unshippedQty <= 0) {
                    continue;
                }

                $stock = WarehouseStock::where('warehouse_id', $item->warehouse_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stock->decrement('stock_reserved', $unshippedQty);

                $item->qty_cancelled += $unshippedQty;
                $item->save();

                $totalCreditRestore += $this->discountService->calculateItemRefundAmount(
                    $lockedOrder,
                    $item,
                    $unshippedQty,
                );
            }

            $this->stateMachine->transition($lockedOrder, OrderStatus::COMPLETED);

            if ($totalCreditRestore > 0) {
                $this->creditLedgerService->credit(
                    customer: $lockedOrder->customer,
                    amount: $totalCreditRestore,
                    reference: $lockedOrder,
                    notes: "Cancel remaining unshipped items for {$lockedOrder->invoice_no}",
                    userId: $userId,
                );
            }

            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                IdempotencyKey::create([
                    'key' => $idempotencyKey,
                    'endpoint' => 'orders.cancel-remaining',
                    'response_status' => 200,
                    'response_body' => [
                        'order_id' => $lockedOrder->id,
                        'status' => $lockedOrder->status->value,
                        'credit_restored' => $totalCreditRestore,
                    ],
                    'created_at' => now(),
                ]);
            }

            return $lockedOrder->fresh(['customer', 'items.product', 'items.warehouse']);
        });
    }
}

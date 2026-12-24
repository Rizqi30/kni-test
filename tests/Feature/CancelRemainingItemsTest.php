<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CancelRemainingItemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_cancel_remaining_unshipped_items_for_partially_shipped_order(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $customer = Customer::create([
            'name' => 'PT Maju Jaya',
            'email' => 'buyer@majujaya.test',
            'credit_limit' => 10_000_000,
            'credit_used' => 2_220_000,
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-JKT',
            'name' => 'Gudang Jakarta',
        ]);

        $product = Product::create([
            'sku' => 'SKU-001',
            'name' => 'Produk Uji',
            'unit_price' => 1_000_000,
        ]);

        $stock = WarehouseStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_on_hand' => 10,
            'stock_reserved' => 1,
            'stock_quarantine' => 0,
        ]);

        $order = Order::create([
            'invoice_no' => 'INV-2026-0001',
            'customer_id' => $customer->id,
            'status' => OrderStatus::PARTIALLY_SHIPPED,
            'subtotal' => 2_000_000,
            'discount_amount' => 0,
            'tax_amount' => 220_000,
            'grand_total' => 2_220_000,
            'refunded_amount' => 0,
            'max_refundable' => 2_220_000,
            'created_by' => $user->id,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'qty_ordered' => 2,
            'qty_shipped' => 1,
            'qty_cancelled' => 0,
            'qty_refunded' => 0,
            'unit_price' => 1_000_000,
            'allocated_discount' => 0,
        ]);

        $response = $this->postJson("/api/orders/{$order->id}/cancel-remaining", [
            'idempotency_key' => 'cancel-key-001',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', OrderStatus::COMPLETED->value);

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'qty_cancelled' => 1,
        ]);

        $this->assertDatabaseHas('warehouse_stocks', [
            'id' => $stock->id,
            'stock_reserved' => 0,
        ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'credit_used' => 1_110_000,
        ]);
    }

    public function test_cannot_cancel_remaining_items_when_order_status_is_not_partially_shipped(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $customer = Customer::create([
            'name' => 'PT Maju Jaya',
            'email' => 'buyer2@majujaya.test',
            'credit_limit' => 10_000_000,
            'credit_used' => 1_110_000,
        ]);

        $order = Order::create([
            'invoice_no' => 'INV-2026-0002',
            'customer_id' => $customer->id,
            'status' => OrderStatus::CONFIRMED,
            'subtotal' => 1_000_000,
            'discount_amount' => 0,
            'tax_amount' => 110_000,
            'grand_total' => 1_110_000,
            'refunded_amount' => 0,
            'max_refundable' => 1_110_000,
            'created_by' => $user->id,
        ]);

        $response = $this->postJson("/api/orders/{$order->id}/cancel-remaining");

        $response->assertStatus(409);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::CONFIRMED->value,
        ]);
    }
}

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

class OrderPartialRefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_fetch_orders(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $customer = Customer::create([
            'name' => 'PT Uji Coba',
            'email' => 'uji@example.com',
            'credit_limit' => 50_000_000,
            'credit_used' => 0,
        ]);

        Order::create([
            'invoice_no' => 'INV-TEST-001',
            'customer_id' => $customer->id,
            'status' => OrderStatus::PARTIALLY_SHIPPED,
            'subtotal' => 1_000_000,
            'discount_amount' => 0,
            'tax_amount' => 110_000,
            'grand_total' => 1_110_000,
            'refunded_amount' => 0,
            'max_refundable' => 1_110_000,
            'created_by' => $user->id,
        ]);

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonFragment(['invoice_no' => 'INV-TEST-001']);
    }

    public function test_guest_cannot_access_orders(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
    }

    public function test_partial_refund_rejects_excess_qty(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $customer = Customer::create([
            'name' => 'PT Uji Coba',
            'email' => 'uji2@example.com',
            'credit_limit' => 50_000_000,
            'credit_used' => 1_110_000,
        ]);

        $warehouse = Warehouse::create(['code' => 'WH-TST', 'name' => 'Gudang Test']);
        $product = Product::create(['sku' => 'SKU-TST', 'name' => 'Produk Test', 'price' => 1_000_000]);

        WarehouseStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_on_hand' => 10,
            'stock_reserved' => 0,
            'stock_quarantine' => 0,
        ]);

        $order = Order::create([
            'invoice_no' => 'INV-TEST-002',
            'customer_id' => $customer->id,
            'status' => OrderStatus::PARTIALLY_SHIPPED,
            'subtotal' => 1_000_000,
            'discount_amount' => 0,
            'tax_amount' => 110_000,
            'grand_total' => 1_110_000,
            'refunded_amount' => 0,
            'max_refundable' => 1_110_000,
            'created_by' => $user->id,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'unit_price' => 1_000_000,
            'qty_ordered' => 1,
            'qty_shipped' => 1,
            'qty_cancelled' => 0,
            'qty_refunded' => 0,
            'allocated_discount' => 0,
        ]);

        $this->postJson("/api/orders/{$order->id}/refund", [
            'items' => [
                ['order_item_id' => $item->id, 'qty' => 2],
            ],
        ])->assertStatus(409);
    }
}

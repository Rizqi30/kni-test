<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\CreditLedger;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@kni.test'],
            [
                'name' => 'Admin B2B',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@kni.test'],
            [
                'name' => 'Staff Gudang',
                'password' => Hash::make('password'),
                'role' => 'staff',
            ]
        );

        $customer1 = Customer::create([
            'name' => 'PT Maju Bersama',
            'email' => 'procurement@majubersama.co.id',
            'credit_limit' => 100_000_000,
            'credit_used' => 30_802_500,
        ]);

        $customer2 = Customer::create([
            'name' => 'CV Sinar Harapan',
            'email' => 'finance@sinarharapan.id',
            'credit_limit' => 50_000_000,
            'credit_used' => 9_990_000,
        ]);

        $whJkt = Warehouse::create(['code' => 'WH-JKT', 'name' => 'Gudang Jakarta Pusat']);
        $whSby = Warehouse::create(['code' => 'WH-SBY', 'name' => 'Gudang Surabaya']);
        $whBdg = Warehouse::create(['code' => 'WH-BDG', 'name' => 'Gudang Bandung']);

        $laptop = Product::create(['sku' => 'LAP-PRO-14', 'name' => 'Laptop Pro 14"', 'price' => 15_000_000]);
        $monitor = Product::create(['sku' => 'MON-4K-27', 'name' => 'Monitor 4K 27"', 'price' => 4_500_000]);
        $keyboard = Product::create(['sku' => 'KEY-MECH-01', 'name' => 'Mechanical Keyboard', 'price' => 1_250_000]);

        foreach ([$whJkt, $whSby, $whBdg] as $wh) {
            WarehouseStock::create([
                'warehouse_id' => $wh->id,
                'product_id' => $laptop->id,
                'stock_on_hand' => 20,
                'stock_reserved' => $wh->id === $whJkt->id ? 2 : 0,
                'stock_quarantine' => 0,
            ]);
            WarehouseStock::create([
                'warehouse_id' => $wh->id,
                'product_id' => $monitor->id,
                'stock_on_hand' => 30,
                'stock_reserved' => $wh->id === $whSby->id ? 3 : 0,
                'stock_quarantine' => 0,
            ]);
            WarehouseStock::create([
                'warehouse_id' => $wh->id,
                'product_id' => $keyboard->id,
                'stock_on_hand' => 50,
                'stock_reserved' => $wh->id === $whJkt->id ? 2 : 0,
                'stock_quarantine' => 0,
            ]);
        }

        // Order 1: PARTIALLY_SHIPPED dengan diskon voucher Rp 1.000.000 & PPN 11%
        // Subtotal: (2*15jt) + (3*4.5jt) + (4*1.25jt) = 30,000,000 + 13,500,000 + 5,000,000 = 48,500,000
        // Diskon: 1,000,000 (dialokasikan proporsional: 618557, 278351, 103092 -> sum = 1,000,000)
        // DPP: 47,500,000 | PPN 11%: 5,225,000 | Grand Total: 52,725,000
        $order1 = Order::create([
            'invoice_no' => 'INV-2026-001',
            'customer_id' => $customer1->id,
            'status' => OrderStatus::PARTIALLY_SHIPPED,
            'subtotal' => 48_500_000,
            'discount_amount' => 1_000_000,
            'tax_amount' => 5_225_000,
            'grand_total' => 52_725_000,
            'refunded_amount' => 0,
            'max_refundable' => 52_725_000,
            'created_by' => $admin->id,
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'warehouse_id' => $whJkt->id,
            'product_id' => $laptop->id,
            'unit_price' => 15_000_000,
            'qty_ordered' => 2,
            'qty_shipped' => 1, // 1 terkirim (bisa di-refund), 1 belum dikirim (bisa di-cancel)
            'qty_cancelled' => 0,
            'qty_refunded' => 0,
            'allocated_discount' => 618_557,
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'warehouse_id' => $whSby->id,
            'product_id' => $monitor->id,
            'unit_price' => 4_500_000,
            'qty_ordered' => 3,
            'qty_shipped' => 2, // 2 terkirim, 1 belum dikirim
            'qty_cancelled' => 0,
            'qty_refunded' => 0,
            'allocated_discount' => 278_351,
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'warehouse_id' => $whJkt->id,
            'product_id' => $keyboard->id,
            'unit_price' => 1_250_000,
            'qty_ordered' => 4,
            'qty_shipped' => 2, // 2 terkirim, 2 belum dikirim
            'qty_cancelled' => 0,
            'qty_refunded' => 0,
            'allocated_discount' => 103_092,
        ]);

        CreditLedger::create([
            'customer_id' => $customer1->id,
            'type' => 'debit',
            'amount' => 52_725_000,
            'balance_after' => 52_725_000,
            'reference_type' => Order::class,
            'reference_id' => $order1->id,
            'notes' => 'Order INV-2026-001 confirmed',
            'created_by' => $admin->id,
        ]);

        // Order 2: CONFIRMED (belum ada yang dikirim)
        $order2 = Order::create([
            'invoice_no' => 'INV-2026-002',
            'customer_id' => $customer2->id,
            'status' => OrderStatus::CONFIRMED,
            'subtotal' => 9_000_000,
            'discount_amount' => 0,
            'tax_amount' => 990_000,
            'grand_total' => 9_990_000,
            'refunded_amount' => 0,
            'max_refundable' => 9_990_000,
            'created_by' => $admin->id,
        ]);

        OrderItem::create([
            'order_id' => $order2->id,
            'warehouse_id' => $whSby->id,
            'product_id' => $monitor->id,
            'unit_price' => 4_500_000,
            'qty_ordered' => 2,
            'qty_shipped' => 0,
            'qty_cancelled' => 0,
            'qty_refunded' => 0,
            'allocated_discount' => 0,
        ]);

        CreditLedger::create([
            'customer_id' => $customer2->id,
            'type' => 'debit',
            'amount' => 9_990_000,
            'balance_after' => 9_990_000,
            'reference_type' => Order::class,
            'reference_id' => $order2->id,
            'notes' => 'Order INV-2026-002 confirmed',
            'created_by' => $admin->id,
        ]);

        // Order 3: COMPLETED (untuk uji validasi gagal saat status sudah completed)
        $order3 = Order::create([
            'invoice_no' => 'INV-2026-003',
            'customer_id' => $customer1->id,
            'status' => OrderStatus::COMPLETED,
            'subtotal' => 15_000_000,
            'discount_amount' => 0,
            'tax_amount' => 1_650_000,
            'grand_total' => 16_650_000,
            'refunded_amount' => 0,
            'max_refundable' => 16_650_000,
            'created_by' => $admin->id,
        ]);

        OrderItem::create([
            'order_id' => $order3->id,
            'warehouse_id' => $whBdg->id,
            'product_id' => $laptop->id,
            'unit_price' => 15_000_000,
            'qty_ordered' => 1,
            'qty_shipped' => 1,
            'qty_cancelled' => 0,
            'qty_refunded' => 0,
            'allocated_discount' => 0,
        ]);
    }
}

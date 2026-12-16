# Aturan Ketat Repository (Wajib Dibaca Sebelum Coding / Prompting AI)

Repository ini adalah project base untuk **Fase 2 Live Coding**. Semua perubahan oleh kandidat maupun AI **wajib** mematuhi aturan berikut:

## 1. Aturan Bisnis (Invariants)
1. **State Machine:** Semua perubahan status `Order` wajib melewati `App\Services\OrderStateMachine`. Status tidak boleh diubah langsung dengan `$order->update(['status' => ...])`.
   - Catatan khusus: Membatalkan sisa item yang belum dikirim pada order berstatus `partially_shipped` harus memindahkan status order menjadi `completed` (bukan `cancelled`).
2. **Stok Multi-Gudang (`warehouse_stocks`):**
   - Barang yang sudah dikirim lalu di-refund/retur wajib masuk ke `stock_quarantine` (bukan `stock_on_hand`).
   - Barang yang belum dikirim lalu di-cancel wajib mengurangi `stock_reserved`.
   - Penguncian multi-gudang (`lockForUpdate()`) wajib diurutkan berdasarkan `warehouse_id` dan `product_id` ascending untuk mencegah deadlock.
3. **Kalkulasi Refund & Pajak:**
   - Perhitungan nominal refund wajib memakai `App\Services\DiscountAllocationService`, memperhitungkan diskon proporsional dan PPN 11%, serta memastikan total refund kumulatif tidak pernah melebihi `orders.max_refundable` (serap selisih pembulatan pada sisa refundable).
4. **Immutable Credit Ledger:**
   - Perubahan `credit_used` pada `Customer` wajib melalui `App\Services\CreditLedgerService` agar selalu tercatat di tabel `credit_ledgers`.
5. **Idempotency:**
   - Endpoint mutasi (`refund` dan `cancel-remaining`) wajib mendukung `idempotency_key` menggunakan tabel `idempotency_keys` agar *double submit* tidak memproses transaksi dua kali.

## 2. Aturan Arsitektur & UI
- **Backend:** Wajib mengikuti alur `Controller -> FormRequest -> Action Class -> Model/Service`. Dilarang menaruh logika bisnis di Controller.
- **Frontend (Vue 3):** Wajib memakai komponen existing (`AppTable.vue`, `AppModal.vue`, `StatusBadge.vue`) dan composable `useApi()`.
- **Larangan Keras:**
  - Dilarang menginstal package baru (`composer require` / `npm install`).
  - Dilarang mengubah skema tabel database (tidak perlu membuat migration baru).
  - Dilarang membuat custom CSS, gradient, atau komponen card/modal baru di luar desain yang sudah ada.

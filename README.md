# KNI B2B Order Management (Live Coding Base Project)

Project base Laravel + Vue 3 untuk **Fase 2 Live Coding** (Sistem B2B Order, Multi-Warehouse & Partial Refund).

## Setup Cepat
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env` (PostgreSQL atau SQLite jika driver `pdo_sqlite` aktif), lalu jalankan:
```bash
php artisan migrate --seed
npm run build
php artisan serve
```

## Akun Login Default
- **Admin:** `admin@kni.test` / `password`
- **Staff:** `staff@kni.test` / `password`

## Dokumen Penting
- `INSTRUCTIONS.md` — Aturan arsitektur, bisnis flow, dan larangan UI (wajib dibaca sebelum mulai).

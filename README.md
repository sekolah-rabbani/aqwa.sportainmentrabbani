# AQWA Gym & Fitness Center

Website + member area AQWA Gym & Fitness Center (Ujung Berung, Bandung).
Dibangun dengan **Laravel 13** (PHP ^8.3, diuji pada PHP 8.5.12).

## Fitur

- Landing page (hero carousel, jadwal Ikhwan/Akhwat, fasilitas, program, harga, galeri, testimoni, FAQ)
- Registrasi & login member (email + password)
- Dashboard member: status membership, sisa hari, jadwal, riwayat pembayaran, kehadiran
- Checkout paket membership
- Integrasi **Tripay** (sandbox/production): create transaction, payment channel, callback webhook
- Aktivasi membership otomatis setelah callback `PAID`

## Kebutuhan

- PHP >= 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`, `gd`, `intl`
- Composer 2
- MySQL 8

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u2989710_sportr
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migration dan seeder paket:

```bash
php artisan migrate
php artisan db:seed --class=PlanSeeder
php artisan serve
```

Buka http://127.0.0.1:8000

## Konfigurasi Tripay

Isi variabel berikut di `.env`:

```env
TRIPAY_MODE=sandbox
TRIPAY_API_KEY=
TRIPAY_PRIVATE_KEY=
TRIPAY_MERCHANT_CODE=
TRIPAY_CALLBACK_URL=https://domain-anda.com/tripay/callback
```

- `TRIPAY_MODE`: `sandbox` atau `production`
- Callback URL didaftarkan di dashboard Tripay. Route: `POST /tripay/callback`
- Signature callback diverifikasi dengan `X-Callback-Signature` (HMAC SHA256 body + private key)
- Route callback sudah dikecualikan dari CSRF di `bootstrap/app.php`

Selama kredensial kosong, halaman checkout menampilkan catatan bahwa pembayaran online belum aktif
dan order tetap dibuat dengan status `unpaid` (bisa dikonfirmasi manual lewat WhatsApp).

## Struktur database

Semua tabel aplikasi memakai prefix **`aq_`** agar tidak bentrok dengan tabel aplikasi lain
di database yang sama:

| Tabel | Keterangan |
|---|---|
| `aq_users` | Member & admin |
| `aq_plans` | Paket membership |
| `aq_memberships` | Membership aktif per member |
| `aq_orders` | Pesanan checkout |
| `aq_payments` | Riwayat pembayaran (Tripay) |
| `aq_attendances` | Kehadiran member |
| `aq_settings` | Pengaturan aplikasi |
| `aq_sessions`, `aq_cache`, `aq_jobs`, `aq_password_reset_tokens` | Infrastruktur Laravel |

## Struktur utama

```
app/
  Http/Controllers/
    Auth/AuthController.php        # login, register, logout
    CheckoutController.php         # checkout + aktivasi membership
    TripayCallbackController.php   # webhook Tripay
    Member/DashboardController.php # dashboard member
  Models/                          # User, Plan, Membership, Order, Payment, Attendance
  Services/TripayService.php       # Tripay API client
config/aqwa.php                    # konfigurasi brand + Tripay
resources/views/
  layouts/app.blade.php
  partials/                        # header, footer, hero, stats, jadwal, dll
  pages/home.blade.php
  auth/, checkout/, dashboard/
public/assets/                     # css, js, img (dari versi HTML statis)
legacy-static/                     # arsip versi HTML statis sebelumnya
```

## Catatan

- `legacy-static/` menyimpan versi HTML/CSS/JS statis sebelum migrasi, sebagai referensi desain.
- Foto interior berasal dari materi resmi AQWA; sebagian foto alat adalah gambar referensi.

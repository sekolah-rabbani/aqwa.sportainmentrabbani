# DEPLOY — AQWA Gym (aqwa-stagging)

Panduan langkah manual yang **tidak** ikut ter-commit (gitignored) atau butuh
tindakan di server. Baca ini sebelum/sesudah deploy.

> Project ini berbagi **satu database** dengan `sportainment-stagging`.
> Lihat juga `sportainment-stagging/DEPLOY-AQWA.md` untuk sisi admin.

---

## 1. Ringkasan: apa yang TIDAK ikut git

| Item | Status | Aksi di server |
|---|---|---|
| `.env` | gitignored | **Buat manual** dari `.env.example` |
| `vendor/` | gitignored | `composer install` |
| `node_modules/`, `public/build` | gitignored | Tidak dipakai (tidak ada `@vite`) |
| `public/storage` | gitignored | `php artisan storage:link` |
| `storage/fonts/` | gitignored | Dibuat otomatis saat PDF pertama digenerate |
| `storage/app/public/signatures/` | gitignored | Dibuat otomatis saat member tanda tangan |
| `storage/app/public/payment-proofs/` | gitignored | Dibuat otomatis saat upload bukti transfer |
| `storage/logs/` | gitignored | Dibuat otomatis |

**Yang IKUT git (tidak perlu disalin manual):**

- `public/assets/fonts/cambria-{regular,bold,italic}.ttf` — 3 file, ~3.3 MB
- `public/assets/img/letterhead-aqwa.{jpg,png}` — kop surat PDF
- `public/assets/img/letterhead-lampiran.jpg` — latar halaman lampiran PDF
- `public/assets/img/qris-statis.png` — QRIS statis
- `public/assets/img/bank/*` — logo bank
- `public/assets/js/jsQR.js`, `qr-scanner.js`
- `public/assets/css/{style,member}.css`

### 1.1 Perbaikan kode yang ikut deploy ini

| File | Perbaikan |
|---|---|
| `config/aqwa.php` | Tambah `public_url` + `sibling_paths` (sebelumnya `config('aqwa.public_url')` = NULL) |
| `config/queue.php` | Tabel queue dibetulkan ke `aq_jobs` / `aq_job_batches` / `aq_failed_jobs` (sebelumnya menunjuk tabel milik sportainment) |
| `app/Support/SharedImage.php` | `otherProjectRoots()` baca `aqwa.sibling_paths`; fallback URL tidak lagi kehilangan prefix `storage/` |
| `.env.example` | Tambah `AQWA_PUBLIC_URL`, `AQWA_SIBLING_PATH`, `SPORTAINMENT_SIBLING_PATH`, `QRIS_STATIC_*` |

### 1.2 Perbaikan bug produksi (rilis terbaru)

| File | Perbaikan |
|---|---|
| `app/Http/Controllers/CheckoutController.php` | Per Visit ditolak kalau tiketnya berlaku hari ini tapi gym sudah tutup; pergeseran paritas maksimal 1 hari (tidak pernah lusa); kirim `serverNowJson` |
| `resources/views/checkout/index.blade.php` | Hitungan sisa jam pakai waktu server (Asia/Jakarta), bukan jam browser; tombol submit dinonaktifkan saat gym tutup |
| `resources/views/checkout/show.blade.php` | Tombol "Saya sudah bayar" kini memberi umpan balik: kartu sukses + blok kirim ulang |
| `resources/views/documents/member-statement.blade.php` | Latar dipasang per halaman (`absolute`) agar tidak bocor ke halaman lampiran; latar INVOICE khusus lampiran |
| `app/Services/MemberDocumentService.php` | Pakai `letterhead-lampiran.jpg` |
| `public/assets/img/letterhead-aqwa.jpg` | Diganti versi HD (1240×1754) |
| `public/assets/img/letterhead-lampiran.jpg` (baru) | Latar lampiran HD |
| `database/migrations/0001_01_01_000020_clean_invalid_member_photos.php` (baru) | Bersihkan `member_photo_path` yang menunjuk file salah |
| `bootstrap/fix-query-string.php` (baru) | Pertahanan terhadap server yang mengisi `QUERY_STRING` dengan path + query (parameter pertama hilang) |
| `public/index.php` | Muat `fix-query-string.php` sebelum Laravel membaca request |
| `app/Http/Controllers/Auth/PasswordResetController.php` (baru) | Fitur lupa password: kirim tautan reset lewat email |
| `app/Mail/ResetPasswordMail.php` (baru) | Email tautan reset password |
| `resources/views/auth/forgot-password.blade.php` (baru) | Form minta tautan reset |
| `resources/views/auth/reset-password.blade.php` (baru) | Form password baru |
| `resources/views/emails/reset-password.blade.php` (baru) | Template email reset |
| `app/Rules/UniquePhoneNumber.php` (baru) | Cek nomor HP unik setelah dinormalisasi (cegah halaman debug 500) |
| `bootstrap/app.php` | Handler exception: `QueryException` & `ModelNotFoundException` jadi pesan ramah |
| `app/Support/MemberCode.php` | Cek keunikan kode juga di `aq_users.member_code` |
| `database/migrations/0001_01_01_000021_add_promo_price_and_hero_url.php` (baru) | Kolom `promo_price`/`promo_starts_at` + `image_url` hero, **memindahkan data harga lama** |
| `database/migrations/0001_01_01_000022_drop_legacy_master_tables.php` (baru) | Hapus tabel kembar lama `aq_plans` & `aq_vouchers` |
| `app/Models/Plan.php` | `effective_price` otomatis memakai harga promo saat dalam rentang |
| `app/Models/HeroSlide.php` | `image_url` dipakai lebih dulu supaya gambar dari admin terbaca |
| `app/Http/Controllers/CheckoutController.php` | Harga & voucher memakai `effective_price` |
| `resources/views/partials/pricing.blade.php`, `auth/register-wizard.blade.php`, `checkout/index.blade.php` | Tampilkan harga promo + harga coret dari harga normal |

> **Wajib:** `letterhead-lampiran.jpg` harus ikut ter-deploy. Kalau tidak,
> halaman lampiran akan tampil tanpa latar.

### 1.2d Harga promo berperiode (perubahan arti kolom)

Sebelumnya `aq_mst_plans` hanya punya `price` (harga promo) dan
`compare_price` (harga coret). Sekarang dipisah supaya promo bisa dijadwalkan:

| Kolom | Arti baru |
|---|---|
| `price` | Harga **normal** (dipakai saat tidak ada promo) |
| `promo_price` | Harga promo (opsional) |
| `promo_starts_at` | Awal promo (kosong = langsung berlaku) |
| `promo_ends_at` | Akhir promo (kosong = tanpa batas) |
| `compare_price` | Tidak dipakai lagi (dikosongkan migrasi) |

Harga yang dipakai otomatis: `promo_price` kalau hari ini di dalam rentang,
kalau tidak `price`.

**Migrasi `000021` memindahkan data lama secara otomatis**: `price` lama
(harga promo) dipindah ke `promo_price`, `compare_price` lama (harga normal)
dipindah ke `price`. Setelah migrate, harga yang tampil **tidak berubah**.

```bash
php artisan migrate --force
# Pastikan 0001_01_01_000021_add_promo_price_and_hero_url ... DONE
```

Cek hasilnya:

```sql
SELECT code, price, promo_price, promo_starts_at, promo_ends_at FROM aq_mst_plans;
-- price = harga normal (lebih besar), promo_price = harga promo
```

### 1.2e Gambar hero dari admin

Gambar hero di-upload dari admin (project sportainment) dan file fisiknya
tersimpan di `public/assets/img/aqwa/hero/` **project sportainment**. Project
aqwa tidak punya file itu, jadi kolom `image_url` menyimpan alamat lengkapnya
dan `HeroSlide::image_url` memakai kolom itu lebih dulu.

Kalau gambar hero tidak berubah setelah upload dari admin:

```sql
SELECT id, title, image, image_url FROM aq_mst_hero_slides;
```

Kalau `image_url` kosong, upload ulang dari admin (otomatis mengisi) atau isi
manual dengan URL lengkap ke file di project sportainment.

### 1.2f Tabel kembar lama: `aq_plans` & `aq_vouchers`

Di database bisa terlihat **dua** tabel paket dan voucher:

| Tabel lama (dihapus) | Tabel yang dipakai |
|---|---|
| `aq_plans` | `aq_mst_plans` |
| `aq_vouchers` | `aq_mst_vouchers` |

Penyebabnya: versi awal memakai nama `aq_plans`/`aq_vouchers`, lalu migrasi
`000008` me-rename keduanya menjadi `aq_mst_*`. Di database yang dimigrasikan
bertahap, versi migrasi yang lebih lama sempat membuat ulang tabel lama
sehingga muncul dua tabel kembar.

Aplikasi **hanya** memakai `aq_mst_plans` dan `aq_mst_vouchers`. Tabel lama
tidak dirujuk kode mana pun dan tidak punya foreign key. Migrasi `000022`
menghapusnya secara otomatis.

Kalau ingin memeriksa sebelum migrate:

```sql
SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('aq_plans','aq_mst_plans','aq_vouchers','aq_mst_vouchers');
```

Data di tabel lama tidak perlu dipindahkan — isinya sudah ada di `aq_mst_*`
(kode dan tanggal pembuatannya sama).

### 1.2g Notifikasi email & Telegram

**Email.** Semua email ditulis ulang dengan layout yang nyaman dibaca di HP:
padding mengecil di layar sempit, baris label/nilai menumpuk (tidak lagi
berdesakan jadi teks turun), tombol melebar penuh, dan tautan panjang di-break.

| Email | Kapan dikirim |
|---|---|
| `welcome` | Setelah daftar akun |
| `verify` | Tautan verifikasi email |
| `reset-password` | Permintaan lupa password |
| `order-created` | Pesanan dibuat (3 varian: Tripay, QRIS, transfer) |
| `payment-reminder` | Pengingat pesanan belum dibayar |
| `payment-status` | Status berubah (paid/expired/failed/refund) |
| `payment-success` | Pembayaran lunas |
| `payment-verified` (baru) | Admin memverifikasi pembayaran manual/cash |
| `order-rejected` (baru) | Admin menolak pesanan |
| `membership-expiring` (baru) | Membership hampir habis |
| `checkin-success` (baru) | Check-in berhasil |
| `documents-ready` (baru) | Dokumen surat pernyataan siap |

**Telegram.** Semua kredensial disimpan di `aq_settings`, jadi bisa diubah dari
admin tanpa deploy ulang. Selama token/chat ID kosong, pengiriman **dilewati
dengan aman** (dicatat `skipped`), tidak pernah menggagalkan alur utama.

| Key di `aq_settings` | Isi |
|---|---|
| `telegram_bot_token` | Token dari @BotFather |
| `telegram_bot_username` | Username bot (opsional, untuk tampilan) |
| `telegram_admin_chat_id` | Group ID info operasional |
| `telegram_developer_chat_id` | Group ID error & log teknis |
| `telegram_admin_enabled` | Saklar kanal admin (`1`/`0`) |
| `telegram_developer_enabled` | Saklar kanal developer (`1`/`0`) |
| `telegram_error_alerts` | Kirim error aplikasi ke developer (`1`/`0`) |

**Cara mengisi:** buka admin → **AQWA → Pengaturan → Notifikasi Telegram**.
Ada panduan langkah mendapatkan Chat ID dan tombol **Tes grup admin/developer**.
Log pengiriman (30 terakhir) juga tampil di halaman itu.

**Event yang dikirim ke grup admin:**

| Event | Isi |
|---|---|
| `user.registered` | Pendaftaran member baru |
| `order.created` | Pesanan baru |
| `order.claimed` | Member menekan "Saya sudah bayar" |
| `order.paid` | Pembayaran diverifikasi |
| `order.rejected` | Pesanan ditolak |
| `attendance.checkin` | Check-in member |

**Event yang dikirim ke grup developer:** `error` (exception server 5xx).
Validasi, 401, 403, dan 404 **tidak** dikirim supaya grup tidak banjir.

**Migrasi:** `0001_01_01_000023_add_telegram_notifications` membuat tabel
`aq_telegram_logs` dan mengisi key pengaturan di atas dengan nilai kosong.

```bash
php artisan migrate --force
# Pastikan 0001_01_01_000023_add_telegram_notifications ... DONE
```

**Tidak perlu worker queue.** Pengiriman berjalan setelah response dikirim
(`dispatchAfterResponse`), jadi halaman tetap cepat dan tidak butuh
`php artisan queue:work`.

### 1.2h Pembayaran bertahap (split payment)

Satu pesanan bisa dibayar dengan **beberapa metode**. Contoh: tagihan
Rp550.000 dibayar Rp200.000 tunai, sisanya Rp350.000 transfer bank.

**Struktur data:**

| Tabel / kolom | Isi |
|---|---|
| `aq_order_payments` (baru) | Satu baris per pembayaran: metode, nominal, tanggal, catatan, penerima |
| `aq_orders.paid_total` | Jumlah yang sudah dibayar |
| `aq_orders.payment_status` | `unpaid` / `partial` / `paid` / `overpaid` |

**Cara pakai di admin:** buka pesanan → panel **Verifikasi pembayaran** →
klik **Tambah metode pembayaran** untuk menambah baris. Setiap baris punya
metode, nominal, tanggal, dan catatan sendiri.

**Aturan aktivasi:**

| Kondisi | Hasil |
|---|---|
| Total belum penuh, centang **Aktifkan membership sekarang** | Pesanan jadi `paid`, membership aktif, sisa tetap tercatat |
| Total belum penuh, tidak dicentang | Pesanan tetap `unpaid`, `payment_status = partial`, sisa bisa dicicil lagi |
| Total sudah penuh | Otomatis `paid` + membership aktif |
| Total melebihi tagihan | `payment_status = overpaid`, kelebihan **dicatat** (tidak dikembalikan otomatis) |

**Hapus baris:** tombol hapus di tiap baris pembayaran; total dihitung ulang
otomatis.

**Migrasi `000024` memindahkan data lama**: setiap order yang sudah punya
`paid_amount` dibuatkan satu baris pembayaran (`is_legacy = 1`), dan
`paid_total` / `payment_status` diisi otomatis. Jadi riwayat lama tetap utuh.

```bash
php artisan migrate --force
# Pastikan 0001_01_01_000024_add_split_payments ... DONE
```

Cek hasilnya:

```sql
SELECT o.reference, o.total, o.paid_total, o.payment_status,
       (SELECT COUNT(*) FROM aq_order_payments p WHERE p.order_id = o.id) AS baris
FROM aq_orders o;
```

> **Catatan:** kolom `paid_amount` lama tetap dipertahankan dan sekarang
> menyimpan total yang sama dengan `paid_total`, supaya laporan lama tidak
> rusak.

### 1.2i Referral & voucher personal

Member lama (A) mengajak member baru (B). Saat checkout, B memasukkan **nomor HP
atau kode member A** di kolom kode (kolom yang sama dengan voucher). Setelah
pembayaran B **lunas**, A menerima voucher khusus.

**Struktur data:**

| Tabel / kolom | Isi |
|---|---|
| `aq_referrals` (baru) | Catatan referral: pengajak, yang diajak, order, status, voucher |
| `aq_mst_vouchers.owner_user_id` | Pemilik voucher. `NULL` = voucher umum |
| `aq_mst_vouchers.source` | `manual` atau `referral` |

**Pengaturan** (di `aq_settings`, bisa diubah dari admin):

| Key | Default | Arti |
|---|---|---|
| `referral_enabled` | `1` | Saklar program referral |
| `referral_discount_percent` | `15` | Potongan voucher (%) |
| `referral_max_discount` | `50000` | Maksimal potongan (Rp) |
| `referral_valid_days` | `370` | Masa berlaku voucher (hari) |
| `referral_max_active_vouchers` | `2` | Maksimal voucher aktif per member |
| `referral_first_transaction_only` | `1` | Kode referral hanya untuk transaksi pertama |

**Aturan yang berlaku:**

| Aturan | Perilaku |
|---|---|
| Kode referral | Nomor HP (semua format) atau kode member pengajak |
| Pengajak harus member aktif | Kalau tidak, kode ditolak |
| Tidak bisa pakai kode sendiri | Ditolak |
| Satu member baru hanya bisa dirujuk sekali | Ditolak kalau sudah pernah |
| Kode referral hanya untuk transaksi pertama | Ditolak kalau member sudah punya order **lunas**. Order gagal/kedaluwarsa tidak dihitung |
| Voucher diberikan saat | Pembayaran B **lunas** (verifikasi admin / callback Tripay) |
| Voucher hanya untuk A | Dicek `owner_user_id`; orang lain ditolak |
| A harus masih member aktif saat memakai | Kalau tidak, voucher ditolak |
| Batas voucher aktif | Dihitung dari voucher yang **belum dipakai & belum kedaluwarsa** |
| Kalau slot penuh | Referral berikutnya **dilewati** (status `skipped`), tidak dibuatkan voucher |
| Tidak bisa digabung voucher lain | Satu kode per transaksi (kolom kode hanya satu) |

**Migrasi `000025`** membuat tabel `aq_referrals`, kolom baru di
`aq_mst_vouchers`, dan mengisi key pengaturan di atas.
**Migrasi `000026`** menambah key `referral_first_transaction_only`.

```bash
php artisan migrate --force
# Pastikan 0001_01_01_000025_add_referrals ... DONE
# Pastikan 0001_01_01_000026_add_referral_first_transaction_setting ... DONE
```

Cek hasilnya:

```sql
SELECT * FROM aq_referrals ORDER BY id DESC LIMIT 10;
SELECT code, owner_user_id, source, value, max_discount, ends_at, used_count
FROM aq_mst_vouchers WHERE source = 'referral';
```

**Halaman admin:** AQWA → Pengaturan → **Referral & Voucher** — untuk mengubah
pengaturan, melihat daftar referral, dan memantau voucher yang terbit.

**Halaman member:** menu **Voucher** di area member (`/member/voucher`) —
menampilkan kode referral miliknya (kode member + nomor HP), daftar voucher
yang didapat, status (bisa dipakai / sudah dipakai / kedaluwarsa), dan tombol
"Pakai sekarang".

### 1.2c Fitur lupa password

Alur: `/lupa-password` → isi email → email berisi tautan → `/reset-password/{token}` → password baru → masuk.

Memakai password broker bawaan Laravel. **Tidak perlu migrasi baru** — tabel
`aq_password_reset_tokens` sudah ada dan sudah dikonfigurasi di
`config/auth.php` (`passwords.users.table`).

Yang perlu dipastikan di server:

1. **`APP_URL` harus benar** — tautan di email memakai `APP_URL`. Kalau salah,
   tautan akan menunjuk ke alamat yang tidak bisa dibuka.
   ```bash
   grep '^APP_URL' .env
   # Harus: APP_URL=https://aqwa.sportainmentrabbani.id
   ```
2. **Email harus bisa terkirim** — lihat bagian **4.5**. Kalau gagal, pengguna
   melihat pesan "Email gagal dikirim..." dan kejadiannya tercatat di
   `aq_email_logs` dengan `status = failed`.
3. **`php artisan config:cache`** setelah mengubah `.env`.

Cek cepat setelah deploy:

```bash
curl -s -o /dev/null -w "%{http_code}\n" https://aqwa.sportainmentrabbani.id/lupa-password
# Harus 200
```

Catatan keamanan: pesan sukses selalu sama baik email terdaftar maupun tidak,
supaya orang tidak bisa menebak email mana yang punya akun. Tautan berlaku
60 menit dan hanya bisa dipakai sekali.

### 1.2b Query string hilang (parameter pertama)

Vhost `sportainmentrabbani.id` mengisi `$_SERVER['QUERY_STRING']` dengan
**path + query**, bukan query saja:

```
REQUEST_URI  : /admin/aqwa/presensi?q=AQW2612OAI
QUERY_STRING : //admin/aqwa/presensi?q=AQW2612OAI   <-- salah
```

PHP mem-parse parameter pertama sebagai `//admin/aqwa/presensi?q`, sehingga
`$_GET['q']` tidak pernah ada. Akibatnya semua pencarian, filter, dan pagination
diam-diam tidak berfungsi. Parameter kedua dan seterusnya tetap masuk — itulah
sebabnya `?x=1&q=AQW2612OAI` justru berhasil.

`bootstrap/fix-query-string.php` membangun ulang `$_GET` dari bagian setelah
path. Pada server yang normal berkas ini tidak melakukan apa pun, jadi aman
dipasang di project ini juga (aqwa saat ini tidak terpengaruh, tapi bisa saja
vhost-nya berubah).

**Cek setelah deploy:**

```bash
curl -s "https://aqwa.sportainmentrabbani.id/simulator?reference=AAA111" | grep -o 'value="AAA111"'
# Harus muncul. Kalau kosong, pastikan public/index.php ikut ter-upload.
```

---

## 2. Kebutuhan server

### 2.1 PHP

| Item | Nilai |
|---|---|
| Versi | **>= 8.3** (diuji 8.5.12) |
| Ekstensi wajib | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`, `intl`, `dom`, `xml`, `curl` |

**`gd` harus punya WebP + FreeType** (dipakai untuk kartu member & QR):

```bash
php -r "print_r(gd_info());"
# Harus: FreeType Support => 1, WebP Support => 1
```

**`intl` wajib** — dipakai `translatedFormat()` untuk tanggal Indonesia
("3 Desember 2026"). Tanpa `intl`, tanggal akan error atau tetap Inggris.

```bash
sudo apt install php8.5-intl php8.5-gd php8.5-mysql php8.5-mbstring php8.5-xml php8.5-zip
```

> **imagick TIDAK diperlukan.** QR dirender manual dari matriks BaconQrCode + GD.

### 2.2 Composer

```bash
composer --version   # butuh Composer 2
```

### 2.3 MySQL

MySQL 8 (atau MariaDB 10.6+). Database **sama** dengan sportainment.

---

## 3. Package yang harus diinstal

Dua package baru ditambahkan ke `composer.json`:

| Package | Versi | Dipakai untuk |
|---|---|---|
| `barryvdh/laravel-dompdf` | `^3.1` | Generate PDF surat pernyataan & kartu member |
| `simplesoftwareio/simple-qrcode` | `^4.2` | QR pada kartu member & poster QR lokasi |

Keduanya sudah ada di `composer.lock`, jadi cukup:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

**Kalau `composer install` gagal** karena lock tidak sinkron:

```bash
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
```

Jangan jalankan `composer update` di produksi.

---

## 4. `.env` — variabel yang wajib diisi

Salin dari `.env.example`, lalu sesuaikan:

```bash
cp .env.example .env
php artisan key:generate   # HANYA kalau .env baru; kalau sudah ada, pakai APP_KEY lama
```

### 4.1 Wajib benar

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...              # PAKAI KEY LAMA kalau .env sudah ada
APP_URL=https://aqwa.sportainmentrabbani.id

APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u2989710_sportr
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

> **Penting:** `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id`.
> Tanpa ini, tanggal dokumen & jam presensi akan salah.

### 4.2 Variabel AQWA

```dotenv
AQWA_WHATSAPP=6285175375475
AQWA_INSTAGRAM=https://www.instagram.com/aqwagymuber/
AQWA_ADDRESS="Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung"
AQWA_OPEN_TIME=07:00
AQWA_CLOSE_TIME=20:00

# Kode QR statis di pintu masuk gym (fallback; nilai utama di tabel aq_settings)
AQWA_GYM_QR_CODE=AQWA-GYM-GATE

# URL publik project ini — dipakai fallback ambil gambar lintas project
AQWA_PUBLIC_URL=https://aqwa.sportainmentrabbani.id
```

### 4.3 Berbagi gambar dengan sportainment (BARU)

Tanda tangan disimpan di project ini, foto member disimpan di project
sportainment. Supaya keduanya bisa saling tampil, isi path folder sibling
**kalau nama folder di server berbeda** dari `aqwa-stagging` /
`sportainment-stagging`:

```dotenv
# Opsional — hanya kalau nama folder di server beda
AQWA_SIBLING_PATH=/var/www/aqwa.sportainmentrabbani.id
SPORTAINMENT_SIBLING_PATH=/var/www/gnigats.sportainmentrabbani.id
```

Kalau folder bersebelahan dengan nama default, boleh dikosongkan.

### 4.4 Pembayaran

```dotenv
# Tripay
TRIPAY_MODE=production
TRIPAY_API_KEY=...
TRIPAY_PRIVATE_KEY=...
TRIPAY_MERCHANT_CODE=...
TRIPAY_CALLBACK_URL=https://aqwa.sportainmentrabbani.id/tripay/callback
TRIPAY_SIMULATOR=false

# Transfer manual
MANUAL_PAYMENT_ENABLED=true
MANUAL_BANK_NAME="BCA Syariah"
MANUAL_ACCOUNT_NUMBER=...
MANUAL_ACCOUNT_HOLDER="AQWA GYM & FITNESS CENTER"
MANUAL_EXPIRES_HOURS=24

# QRIS statis
QRIS_STATIC_ENABLED=true
QRIS_STATIC_IMAGE=assets/img/qris-statis.png
QRIS_STATIC_MERCHANT="AQWA GYM & FITNESS CENTER"
```

### 4.5 Email

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...          # App Password Gmail, bukan password akun
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@sportainmentrabbani.id"
MAIL_FROM_NAME="[AQWA GYM] - SPORTAINMENT RABBANI"
```

Email dipakai untuk verifikasi pendaftaran, notifikasi pesanan, dan **tautan
lupa password**. Kalau SMTP gagal, fitur lupa password tidak akan bekerja —
pengguna melihat pesan "Email gagal dikirim...". Cek `aq_email_logs` untuk
melihat kegagalan:

```sql
SELECT to_email, template, status, error, created_at
FROM aq_email_logs
WHERE status = 'failed'
ORDER BY id DESC LIMIT 10;
```

### 4.6 Nama tabel queue/cache/session (JANGAN diubah)

Karena database dipakai bersama sportainment, semua tabel infrastruktur
diberi prefix `aq_`. Nilai default di `config/` sudah benar — **jangan**
set variabel berikut ke nama tanpa prefix:

| Config | Default benar | Jangan diisi |
|---|---|---|
| `DB_QUEUE_TABLE` | `aq_jobs` | `jobs` |
| `DB_CACHE_TABLE` | `aq_cache` | `cache` |
| `SESSION_TABLE` | `aq_sessions` | `sessions` |

`queue.batching.table` = `aq_job_batches` dan `queue.failed.table` =
`aq_failed_jobs` di-hardcode di `config/queue.php`.

> Kalau salah, job & cache akan menulis ke tabel milik sportainment dan
> bisa saling menimpa.

---

## 5. Langkah deploy

```bash
cd /var/www/aqwa.sportainmentrabbani.id

# 1. Dependensi
composer install --no-dev --optimize-autoloader --no-interaction

# 2. Symlink storage (WAJIB — dipakai tanda tangan & bukti transfer)
php artisan storage:link

# 3. Migrasi database
php artisan migrate --force

# 4. Bersihkan & cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Restart PHP
sudo systemctl reload php8.5-fpm 2>/dev/null || sudo systemctl reload php-fpm
```

### 5.1 Permission

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

Folder yang **harus writable**:

- `storage/app/public/signatures/` — tanda tangan member
- `storage/app/public/payment-proofs/` — bukti transfer
- `storage/fonts/` — cache font dompdf
- `storage/logs/`
- `bootstrap/cache/`

---

## 6. Migrasi database

### 6.1 Migrasi baru (dari commit terakhir)

| File | Isi |
|---|---|
| `0001_01_01_000007_add_pricing_fields_to_aq_plans` | Kolom harga & promo paket |
| `0001_01_01_000008_rename_master_tables_to_aq_mst` | Rename tabel master |
| `0001_01_01_000009_create_aq_mst_content_tables` | Fasilitas, FAQ, hero, program, jam |
| `0001_01_01_000010_create_aq_mst_payment_methods_table` | Metode pembayaran |
| `0001_01_01_000011_add_logo_to_aq_mst_payment_methods` | Logo metode bayar |
| `0001_01_01_000012_add_visit_and_cash_fields` | Visit date, checkin code, cash |
| `0001_01_01_000013_add_attendance_v2_fields` | Presensi v2 + token QR |
| `0001_01_01_000014_allow_multi_checkin_per_day` | Multi check-in per hari |
| `0001_01_01_000015_normalize_phones_and_member_codes` | **Normalisasi data** |
| `0001_01_01_000016_add_member_documents` | Dokumen + kolom tanda tangan/foto |
| `0001_01_01_000017_member_code_not_unique_per_row` | Member code tidak unik per baris |
| `0001_01_01_000018_backfill_member_documents` | **Backfill** lampiran lama |
| `0001_01_01_000019_add_image_urls` | Kolom `signature_url`, `member_photo_url` |
| `0001_01_01_000020_clean_invalid_member_photos` | **Bersihkan foto member tidak valid** (lihat 6.4) |
| `0001_01_01_000029_add_employee_kpk` | **KPK karyawan**: tabel `aq_employee_links`, kolom KPK di `aq_orders`, metode bayar `kpk` |
| `0001_01_01_000030_add_employee_link_approval` | **Deklarasi hubungan + persetujuan admin** (status, declared_name, name_match, reviewed_*) |
| `0001_01_01_000031_backfill_employee_link_name_match` | **Backfill** name_match data lama + petakan `family` → `other` |

### 6.1b KPK (Kredit Pembelanjaan Karyawan)

Fitur baru: karyawan Yayasan Rabbani bisa membayar membership **1 Bulan**
dengan KPK (dipotong dari gaji). Syaratnya:

- NIK karyawan aktif (`hr_karyawan.kontrak = 1`) di database internal HR.
- Paket yang dipilih **1 Bulan** (paket lain tidak bisa KPK).
- Satu NIK maksimal **2 akun AQWA** (karyawan + 1 keluarga).
- KPK tidak bisa digabung dengan voucher/referral (harga penuh).

**Wajib: tambahkan koneksi database internal di `.env` production.**

```dotenv
DB_INTERNAL_CONNECTION=mysql
DB_INTERNAL_HOST=127.0.0.1
DB_INTERNAL_PORT=3306
DB_INTERNAL_DATABASE=sistem_sekolah_new
DB_INTERNAL_USERNAME=...
DB_INTERNAL_PASSWORD=...
```

Koneksi ini **hanya untuk baca** (`hr_karyawan`, `mst_email_karyawan`).
Jangan pernah menjalankan `migrate`/`db:wipe` dengan `--database=internal`.

Setelah mengubah `.env`:

```bash
php artisan config:clear
php artisan config:cache
```

Cek koneksi:

```bash
php artisan tinker --execute="dump(DB::connection('internal')->table('hr_karyawan')->count());"
```

Kalau koneksi gagal, checkout dengan NIK akan menampilkan pesan
"Data karyawan sedang tidak bisa diakses" — alur lain tetap normal.

**Catatan data:** hanya sebagian karyawan punya email di `mst_email_karyawan`.
Kalau email tidak ada, pendaftaran KPK tetap boleh jalan dan email notifikasi
ke karyawan dilewati (dicatat di log).

**Deklarasi hubungan (migration `0001_01_01_000030`):**

Sistem **tidak lagi menebak** karyawan/keluarga dari urutan pendaftaran.
Member menyatakan sendiri hubungannya saat checkout (dropdown), lalu admin
menyetujui. Nama tidak ditanyakan — admin memakai nama akun AQWA.
Relasi baru berstatus `pending`; pembayaran KPK tidak bisa diverifikasi
sampai admin menyetujui. Relasi yang ditolak tidak memakan kuota 2 akun.

Data lama otomatis diisi: `name_match` dihitung ulang dan nilai `family`
dipetakan ke `other` (migration `0001_01_01_000031`). Status data lama
dibiarkan `pending` supaya admin meninjaunya.

### 6.2 Migrasi lama yang tabelnya sudah ada

**Sudah diperbaiki di rilis ini.** Migrasi berikut sebelumnya tidak punya guard
`hasTable` sehingga error `Table already exists` kalau tabelnya sudah dibuat
manual / oleh project lain. Sekarang semuanya dibungkus `hasTable`/`hasColumn`
dan aman dijalankan berulang:

| Migrasi | Tabel |
|---|---|
| `0001_01_01_000000_create_aq_users_table` | `aq_users`, `aq_password_reset_tokens`, `aq_sessions` |
| `0001_01_01_000003_create_aq_gym_tables` | `aq_mst_plans`, `aq_memberships`, `aq_orders`, `aq_payments`, `aq_attendances`, `aq_settings` |
| `0001_01_01_000004_add_member_profile_fields` | `aq_email_logs` + kolom profil |
| `0001_01_01_000005_add_manual_payment_fields` | kolom pembayaran manual |
| `0001_01_01_000006_create_aq_vouchers_table` | `aq_mst_vouchers` |

Masih tanpa guard (kalau tabelnya sudah ada, tandai manual seperti di 6.4):

| Migrasi | Tabel |
|---|---|
| `0001_01_01_000010_create_aq_mst_payment_methods_table` | `aq_mst_payment_methods` |
| `0001_01_01_000011_add_logo_to_aq_mst_payment_methods` | kolom `logo` |

### 6.3 Peringatan migrasi data

Tiga migrasi **mengubah data**, bukan hanya struktur:

| Migrasi | Efek | Bisa dibalik? |
|---|---|---|
| `...000015_normalize_phones_and_member_codes` | Nomor HP → `08xxx`, `member_code` → format baru | ❌ Tidak |
| `...000018_backfill_member_documents` | Buat lampiran untuk order lunas lama | ❌ Tidak |
| `...000012_add_visit_and_cash_fields` | Insert baris metode bayar `cash` | ✅ Ya |

**Backup database sebelum migrate:**

```bash
mysqldump -u USER -p u2989710_sportr > ~/backup_aqwa_$(date +%Y%m%d_%H%M).sql
```

### 6.4 Kalau `migrate` gagal karena tabel sudah ada

Database ini dipakai bersama sportainment, jadi sebagian tabel sudah ada
sebelum project ini di-deploy.

**Sejak rilis ini, migrasi `0001_01_01_000000` s/d `0001_01_01_000006` sudah
dibungkus guard `hasTable` / `hasColumn`**, jadi `php artisan migrate --force`
aman dijalankan di database yang sudah terisi. Tidak ada langkah manual yang
diperlukan.

Kalau masih muncul `Table already exists` dari migrasi lain, tandai migrasi
tersebut sebagai sudah jalan tanpa mengeksekusi:

```bash
php artisan tinker
```

```php
DB::table('migrations')->insert([
    ['migration' => '0001_01_01_000010_create_aq_mst_payment_methods_table', 'batch' => 1],
    ['migration' => '0001_01_01_000011_add_logo_to_aq_mst_payment_methods', 'batch' => 1],
]);
```

Lalu jalankan `php artisan migrate --force` lagi.

> Cek dulu mana yang sudah ada:
> `php artisan migrate:status`

### 6.5 Migrasi pembersih foto member

Data lama bisa menyimpan `member_photo_path` yang menunjuk ke file tanda tangan,
sehingga presensi admin menampilkan tanda tangan sebagai foto member.

```bash
php artisan migrate --path=database/migrations/0001_01_01_000020_clean_invalid_member_photos.php --force
```

Migrasi ini **hanya** mengosongkan baris yang `member_photo_path`-nya identik
dengan `signature_path`. Foto member yang valid tidak disentuh.

> **Kenapa tidak mengecek keberadaan file?** Foto member disimpan oleh admin
> sportainment di `public/assets/img/aqwa/members/` milik project
> **sportainment**, bukan project aqwa. Kalau migrasi mengecek file dari sisi
> aqwa, semua foto valid akan dianggap hilang lalu terhapus.

Setelah migrasi, admin perlu mengunggah ulang foto member yang terdampak lewat
`/admin/aqwa/member/{id}` di sportainment.

---

## 7. Seeder (opsional, sekali saja)

Seeder bersifat **idempotent** (`updateOrCreate`), jadi aman dijalankan ulang.

```bash
php artisan db:seed --class=PlanSeeder --force
php artisan db:seed --class=OperatingHourSeeder --force
php artisan db:seed --class=PaymentMethodSeeder --force
php artisan db:seed --class=FacilitySeeder --force
php artisan db:seed --class=ProgramSeeder --force
php artisan db:seed --class=FaqSeeder --force
php artisan db:seed --class=HeroSlideSeeder --force
php artisan db:seed --class=VoucherSeeder --force
```

**Jangan** jalankan `php artisan db:seed` (DatabaseSeeder) di produksi — itu
membuat user `test@example.com` **dan** menjalankan semua seeder sekaligus.
Pakai `--class=` satu per satu seperti di atas.

### 7.1 Data yang perlu dicek setelah seed

| Tabel | Cek |
|---|---|
| `aq_mst_plans` | 4 paket: 1/6/12 bulan + Per Visit |
| `aq_mst_operating_hours` | Senin–Sabtu 07:00–20:00, Minggu 07:00–16:00 |
| `aq_mst_payment_methods` | Ada baris `cash` (Bayar di Tempat) |
| `aq_settings` | Baris `gym_qr_code` |

**Jam operasional** menentukan peringatan "sisa X jam" di checkout Per Visit.
Kalau kosong, peringatan tidak muncul.

**`aq_settings.gym_qr_code`** — kalau belum ada, sistem pakai
`config('aqwa.gym_qr_code')`. Bisa diisi dari admin AQWA
(`/admin/aqwa/qr-lokasi`).

---

## 8. Cek berhasil

```bash
php artisan --version
# Laravel Framework 13.x

php artisan route:list --except-vendor | tail -3
# Showing [39] routes

php artisan migrate:status
# Semua batch terisi, tidak ada Pending
```

Buka browser:

| URL | Harus |
|---|---|
| `https://aqwa.sportainmentrabbani.id/` | Landing page tampil |
| `/masuk` | Form login |
| `/checkout` | Halaman checkout |
| `/member/dokumen` | Butuh login; gambar tanda tangan/foto tampil |
| `/member/kartu/download` | PNG kartu terunduh |
| `/member/dokumen/{id}/unduh` | PDF surat pernyataan terunduh |

### 8.1 Cek PDF

```bash
# Harus ada 3 halaman pernyataan + 1 lampiran
php artisan tinker
```

```php
$u = App\Models\User::whereNotNull('signature_path')->first();
$d = App\Models\MemberDocument::where('user_id', $u->id)->first();
$pdf = app(App\Services\MemberDocumentService::class)->pdf($u, $d);
$pdf->save(storage_path('app/cek.pdf'));
```

Buka `storage/app/cek.pdf` — harus 4 halaman, font Cambria, tanggal Indonesia.

### 8.2 Cek gambar lintas project

```bash
php artisan tinker
```

```php
$u = App\Models\User::whereNotNull('member_photo_path')->first();
echo $u->memberPhotoUrl();   // harus URL yang bisa dibuka
```

Kalau `null` atau 404 → isi `AQWA_SIBLING_PATH` / `SPORTAINMENT_SIBLING_PATH`
di `.env`, lalu `php artisan config:cache`.

---

## 9. Kalau error

| Error | Penyebab | Perbaikan |
|---|---|---|
| `Class "Dompdf\..." not found` | `composer install` belum jalan | `composer install --no-dev` |
| PDF kosong / font salah | `storage/fonts` tidak writable | `chmod -R ug+rwX storage` |
| Tanggal tetap Inggris | `intl` tidak ada / locale salah | Install `php-intl`, set `APP_LOCALE=id` |
| `Call to undefined function transliterator_transliterate` | `intl` hilang | Install `php-intl` |
| Gambar tanda tangan 404 | `public/storage` belum ada | `php artisan storage:link` |
| Foto member tidak tampil di admin | Path sibling beda | Isi `AQWA_SIBLING_PATH` di `.env` sportainment |
| `Table 'aq_users' already exists` | Migrasi lama tanpa guard | Lihat bagian **6.4** |
| Per Visit tidak bisa dibeli padahal gym buka | Jam operasional di DB salah / `close_time` kosong | Cek `aq_mst_operating_hours` |
| Per Visit ditolak "jam operasional sudah tutup" | Memang sudah lewat jam tutup dan tiket berlaku hari ini | Bukan bug — pilih membership atau kembali besok |
| Tombol "Saya sudah bayar" tidak bereaksi | Cache view lama | `php artisan view:clear` |
| **Semua** pencarian / filter / pagination kosong | `QUERY_STRING` berisi path + query | Lihat bagian **1.2b** — pastikan `bootstrap/fix-query-string.php` dan `public/index.php` ter-upload |
| `?q=AAA` gagal tapi `?x=1&q=AAA` berhasil | Gejala khas bug `QUERY_STRING` di atas | Lihat bagian **1.2b** |
| Tautan lupa password menunjuk alamat salah | `APP_URL` di `.env` keliru | Perbaiki `APP_URL`, lalu `php artisan config:cache` |
| Email lupa password tidak sampai | SMTP gagal / masuk spam | Cek `aq_email_logs` (`status = failed`), lihat bagian **4.5** |
| "Email gagal dikirim" saat minta tautan | SMTP menolak | Cek kredensial `MAIL_*`, lihat bagian **4.5** |
| Tautan reset "kedaluwarsa atau tidak valid" | Sudah lewat 60 menit atau sudah dipakai | Minta tautan baru dari `/lupa-password` |
| Harga promo tidak dipakai | Migrasi `000021` belum jalan | `php artisan migrate --force` |
| Harga tampil dobel / coret salah | Data lama belum dipindah | Jalankan migrasi `000021` |
| Gambar hero tidak berubah | `image_url` kosong di `aq_mst_hero_slides` | Upload ulang dari admin, lihat **1.2e** |
| Ada tabel `aq_plans` / `aq_vouchers` dobel | Sisa tabel lama | Jalankan migrasi `000022`, lihat **1.2f** |
| Telegram tidak terkirim | Token/chat ID kosong atau bot belum jadi anggota grup | Buka admin → Notifikasi Telegram, lihat log, lihat **1.2g** |
| Log Telegram `skipped` | Token atau Chat ID belum diisi | Isi di halaman Notifikasi Telegram |
| Log Telegram `failed: Unauthorized` | Token bot salah | Salin ulang token dari @BotFather |
| Log Telegram `failed: chat not found` | Chat ID salah / bot belum di grup | Tambahkan bot ke grup, ambil ulang Chat ID |
| Email tampak sempit di HP | Cache view lama | `php artisan view:clear` |
| Pembayaran bertahap tidak muncul | Migrasi `000024` belum jalan | `php artisan migrate --force`, lihat **1.2h** |
| `paid_total` selalu 0 | Data lama belum dimigrasi | Jalankan migrasi `000024` |
| Membership tidak aktif walau sudah bayar | Total belum penuh dan "Aktifkan sekarang" tidak dicentang | Centang di form verifikasi, lihat **1.2h** |
| Kode referral ditolak | Pengajak belum member aktif, atau kode sudah dipakai | Cek `aq_referrals`, lihat **1.2i** |
| Voucher referral tidak terbit | Slot voucher aktif penuh | Naikkan `referral_max_active_vouchers`, lihat **1.2i** |
| Voucher referral tidak bisa dipakai | Bukan pemilik, atau membership pemilik tidak aktif | Cek `owner_user_id` di `aq_mst_vouchers` |
| Kode referral ditolak "sudah pernah bertransaksi" | Aturan transaksi pertama aktif | Matikan `referral_first_transaction_only` kalau tidak diinginkan |
| Lampiran PDF tanpa latar | `letterhead-lampiran.jpg` tidak ter-deploy | Salin `public/assets/img/letterhead-lampiran.jpg` |
| Latar PDF dobel / bocor ke lampiran | Cache view lama | `php artisan view:clear` |
| QR tidak muncul di kartu | `gd` tanpa WebP | Install `php-gd` dengan WebP |
| `No application encryption key` | `APP_KEY` kosong | `php artisan key:generate` (atau salin key lama) |
| Session hilang terus | `storage` tidak writable | `chmod -R ug+rwX storage bootstrap/cache` |
| 500 di semua halaman | Cache lama | `php artisan optimize:clear` |

---

## 10. Rollback

```bash
cd /var/www/aqwa.sportainmentrabbani.id
git log --oneline -5
git checkout <commit-lama>
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
```

**Database:** migrasi `000015` dan `000018` tidak bisa dibalik. Restore backup:

```bash
mysql -u USER -p u2989710_sportr < ~/backup_aqwa_YYYYMMDD_HHMM.sql
```

---

## 11. Ringkasan 1 baris

```bash
cd /var/www/aqwa.sportainmentrabbani.id && composer install --no-dev --optimize-autoloader --no-interaction && php artisan storage:link && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan --version
```

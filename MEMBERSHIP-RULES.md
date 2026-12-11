# Aturan Membership & Pembayaran (v2)

Dokumen ini mencatat aturan baru yang berlaku di AQWA Gym dan perubahan yang menyertainya.

## 1. Tanggal mulai membership

**Tanggal mulai = tanggal pembayaran diverifikasi.** User tidak lagi memilih tanggal mulai.

| Metode bayar | Kapan membership mulai |
|---|---|
| Tripay (VA / E-Wallet / QRIS instan) | Saat callback `PAID` diterima |
| Transfer bank / QRIS manual | Saat admin memverifikasi pembayaran |
| Bayar di Tempat (cash) | Saat petugas verifikasi pembayaran tunai |

Implementasi: `CheckoutController::activate()` memakai `now()` sebagai `starts_at`, bukan lagi `preferred_start_date`.

Kolom `aq_users.preferred_start_date` tetap ada di database untuk kompatibilitas data lama, tetapi **tidak dipakai lagi** dan tidak ditampilkan di form.

## 2. Durasi: 1 bulan = 30 hari

| Paket | Durasi |
|---|---|
| 1 Bulan | 30 hari |
| 6 Bulan | 180 hari |
| 12 Bulan | 360 hari |
| Per Visit | 1 kunjungan |

Implementasi: `Plan::duration_days` = `duration_months × 30`. `Membership::ends_at` = `starts_at + duration_days`.

Contoh: bayar 11 Des 2026 → aktif 11 Des 2026 s/d 10 Jan 2027 (30 hari).

### Perpanjangan (stacking)

Kalau user membeli lagi saat masih punya membership aktif, masa aktif **ditumpuk**:

- Membership baru mulai **sehari setelah** membership aktif terakhir berakhir.
- Tidak ada masa aktif yang hilang.

Contoh: membership aktif s/d 10 Jan 2027, beli 1 bulan lagi → membership baru 11 Jan 2027 s/d 9 Feb 2027.

Implementasi: `CheckoutController::activate()` mencari membership aktif terakhir (`ends_at >= hari ini`), lalu memakai `ends_at + 1 hari` sebagai `starts_at`.

## 3. Paket Per Visit

- `aq_mst_plans.type = 'visit'`, `is_purchasable = 1`.
- Bisa dipilih di checkout dan halaman harga.
- **Tanggal kunjungan ditentukan sistem**, bukan dipilih user.
- **Tiket hanya berlaku pada hari pembelian.** Kalau tidak datang hari itu,
  tiket **hangus** — tidak bisa reschedule, tidak bisa refund.
- **Tanggal harus sesuai jadwal gender:**
  - Laki-laki (ikhwan) → tanggal **ganjil**
  - Perempuan (akhwat) → tanggal **genap**
  - Kalau hari ini tidak cocok, tanggal otomatis bergeser ke **besok**.
    Contoh: perempuan mendaftar tanggal 11 → tiket berlaku tanggal 12.
- Tidak membuat baris `aq_memberships` — hanya pass kunjungan.
- Setelah lunas, kode check-in dipakai untuk masuk.

### Peringatan di checkout

Halaman checkout menampilkan:

| Info | Isi |
|---|---|
| Tiket berlaku | Tanggal visit (hari ini atau besok) |
| Catatan jadwal | "Hari ini sesuai jadwal kamu" / penjelasan kenapa bergeser |
| Jam operasional | `07:00 – 20:00` |
| Sisa waktu | "4 jam 38 menit lagi sebelum tutup (20:00)" |
| Peringatan | Tiket hangus kalau tidak datang hari itu |

Sisa waktu juga tampil di halaman presensi member.

### Tidak ada reschedule

Route `POST /checkout/{order}/reschedule` dan method
`CheckoutController::reschedule()` sudah **dihapus**. Halaman pesanan hanya
menampilkan peringatan bahwa tanggal tidak bisa diubah.

## 4. Bayar di Tempat (Cash)

Metode baru `aq_mst_payment_methods.code = 'cash'`, `type = 'cash'`.

Alur:

1. User pilih **Bayar di Tempat (Cash)** di checkout.
2. Klik **Buat pesanan** → halaman pesanan menampilkan:
   - QR code berisi `checkin_code`
   - Data pendaftaran (nama, email, WhatsApp, jenis kelamin, kontak darurat, paket, tanggal kunjungan)
   - Total bayar tunai
3. Petugas memindai QR / membuka halaman pesanan.
4. Petugas (admin) klik **Verifikasi Pembayaran Tunai** → isi nama petugas.
5. Sistem mencatat `aq_payments` (provider `cash`), set `status = paid`, dan mengaktifkan membership mulai tanggal verifikasi.

Cash tidak memakai kode unik dan tidak punya batas waktu bayar (`expires_at = null`).

## 5. Kontak darurat wajib

Berlaku di **form daftar** dan **checkout (buat akun)**:

| Field | Aturan |
|---|---|
| `emergency_name` | required |
| `emergency_relation` | required |
| `emergency_phone` | required |

Alasan: keselamatan saat latihan. Data ditampilkan di halaman pesanan cash untuk verifikasi di tempat.

## 6. Perubahan skema

Migrasi: `0001_01_01_000012_add_visit_and_cash_fields.php`

| Tabel | Kolom baru |
|---|---|
| `aq_orders` | `visit_date`, `checkin_code` (unik), `verified_by_name` |
| `aq_memberships` | `order_id`, `duration_days` |
| `aq_mst_payment_methods` | baris `cash` |

## 7. Route baru

| Method | URI | Nama | Akses |
|---|---|---|---|
| POST | `/checkout/{order}/verifikasi-cash` | `checkout.verifyCash` | Admin AQWA, atau pemilik pesanan saat `APP_ENV=local` |

> Route `checkout.reschedule` sudah dihapus — tiket visit tidak bisa diubah tanggalnya.

## 8. Yang perlu dikonfirmasi pengelola

- Nominal dan kebijakan refund untuk paket Per Visit — **tidak ada refund, tiket hangus kalau tidak datang hari itu**.
- Apakah cash boleh untuk semua paket — **ya, semua paket**.
- Format QR check-in: saat ini berisi `checkin_code` (`AQW-XXXXXXXXXX`).

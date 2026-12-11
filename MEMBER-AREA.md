# Member Area & Presensi — AQWA

Dokumen ini menjelaskan area member AQWA, alur presensi, dan integrasi dengan admin Sportainment.

## 1. Pembagian tanggung jawab

| Project | Isi |
|---|---|
| **aqwa-stagging** (ini) | Semua sisi pelanggan gym: daftar, checkout, dashboard, kartu, presensi mandiri |
| **sportainment-stagging** | Admin: scan barcode, check-in/out manual, kelola data |

Admin **tidak** dibuat di project ini. Yang disediakan hanya endpoint API untuk dipanggil admin.

## 2. Struktur halaman member

| Halaman | Route | Isi |
|---|---|---|
| Dashboard | `/dashboard` | Status membership, panel presensi, statistik, riwayat singkat |
| Presensi | `/member/presensi` | Check-out, sesi hari ini, scan QR lokasi, riwayat bulanan |
| Kartu & Tiket | `/member/kartu` | Kartu member (flip), tiket visit, unduh PNG, cetak PDF |
| Pesanan | `/member/pesanan` | Riwayat + filter, detail pesanan |
| Profil | `/member/profil` | Data diri, kontak darurat, ubah password |

> **Poster QR lokasi tidak ada di sini.** Poster dikelola admin di
> `sportainment-stagging` → `/admin/aqwa/qr-lokasi`.

Layout: `resources/views/layouts/member.blade.php` + `public/assets/css/member.css`.
Sidebar di desktop, bottom nav di mobile (≤900px).

## 3. Tiga metode check-in

| # | Metode | Siapa | Implementasi |
|---|---|---|---|
| 1 | User scan QR statis di gym | Member | `POST /member/presensi/scan` dengan `AQWA_GYM_QR_CODE` |
| 2 | Resepsionis scan QR user | Resepsionis | Admin AQWA di sportainment-stagging (`/admin/aqwa/presensi`) |
| 3 | Resepsionis input identitas | Resepsionis | Admin AQWA di sportainment-stagging (cari nomor HP / email) |

Metode #2 dan #3 UI-nya ada di project **sportainment-stagging**, bukan di sini.
Kedua project memakai database yang sama, jadi admin membaca tabel `aq_*`
langsung — **tidak ada API antar-project**.

> **Check-in mandiri lewat tombol tidak tersedia.** Member hanya bisa check-in
> lewat scan QR lokasi atau dibantu resepsionis. Tombol **check-out** tetap
> tersedia langsung di halaman presensi dan dashboard.

### Metode 1 — QR statis di gym

- Kode disimpan di tabel **`aq_settings`** (key `gym_qr_code`) supaya bisa diubah
  dari admin AQWA tanpa deploy ulang. Fallback ke `config('aqwa.gym_qr_code')`
  kalau belum diisi.
- Poster dicetak dari admin: `sportainment-stagging` → `/admin/aqwa/qr-lokasi`.
- `AttendanceService::toggleByLocation()` menentukan aksi otomatis:
  - sedang di dalam (ada sesi terbuka) → **check-out**
  - belum masuk → **check-in**
- Kamera dibuka dari halaman presensi (`public/assets/js/qr-scanner.js` + `jsQR.js`).
  Kalau kamera tidak tersedia atau izin ditolak, user bisa mengetik kode manual.

### Kode yang bisa dipindai / disebutkan

| Kode | Sumber | Contoh |
|---|---|---|
| `member_code` | Kartu member | `AQW-6NP4DETA` |
| `checkin_code` | Tiket visit | `AQW-B2CLPVIGMO` |
| `reference` | Order | `AQW-261211-IQCEZD` |
| Nomor HP | Profil user | `080088008800`, `6280088008800`, `+6280088008800` |
| Email | Profil user | `nama@email.com` |
| `id` user | Angka | `13` |

Nomor HP dinormalisasi otomatis (awalan `0`, `62`, `+62` semuanya cocok).

## 4. Aturan akses presensi

`AttendanceService::accessFor()` menentukan boleh masuk atau tidak:

1. **Membership aktif** — hari ini di antara `starts_at..ends_at`
2. **Visit pass lunas & belum dipakai** — `status = paid`, `visit_date = hari ini`, belum punya attendance
3. Selain itu ditolak dengan alasan spesifik (kadaluwarsa, belum mulai, tiket beda tanggal, tiket sudah dipakai)

Tambahan:
- **Jadwal gender**: ikhwan tanggal ganjil, akhwat tanggal genap
- **Member boleh check-in berkali-kali sehari** (pagi & malam) — tiap check-in membuat baris `aq_attendances` baru
- **Tiket visit hanya sekali pakai** — setelah check-in, tiket hangus dan tidak bisa dipakai lagi
- **Tiket visit hanya berlaku pada hari pembelian** — kalau lewat tanggal, tiket hangus (tidak bisa reschedule)
- **Satu sesi terbuka pada satu waktu** — harus check-out dulu sebelum check-in sesi berikutnya
- **Check-in hanya lewat QR lokasi atau resepsionis** — tidak ada tombol check-in mandiri di member area

### Alur multi-sesi

```
pagi:  check-in 07:10  → sesi #1 terbuka
       check-out 08:40 → sesi #1 tertutup
malam: check-in 18:05  → sesi #2 terbuka
       check-out 19:30 → sesi #2 tertutup
```

`todayStatus()` mengembalikan `sessions` (semua sesi hari ini) dan `attendance`
(sesi terbuka, atau sesi terakhir kalau semua sudah ditutup).

## 5. Dokumen keanggotaan

Alur wajib sebelum presensi bisa dilakukan:

1. User isi data pendaftaran (sekaligus buat akun)
2. Admin verifikasi pembayaran (nominal diterima + tanggal transaksi)
3. Membership aktif, tapi **presensi diblokir** sampai 2 dokumen lengkap:
   - **Tanda tangan** surat pernyataan (user, sekali saja)
   - **Foto member** (diambil admin saat kunjungan pertama)

### Halaman member

| Halaman | Route | Isi |
|---|---|---|
| Dokumen | `/member/dokumen` | Status kelengkapan + daftar lampiran per transaksi |
| Tanda tangan | `/member/dokumen/tanda-tangan` | Canvas tanda tangan digital |
| Unduh PDF | `/member/dokumen/{id}/unduh` | Generate on-the-fly |
| Pratinjau | `/member/dokumen/{id}/pratinjau` | Inline PDF |

### Struktur dokumen PDF

| Bagian | Isi | Frekuensi |
|---|---|---|
| Surat Pernyataan | Keanggotaan, Tata Tertib, Kesadaran Risiko | Sekali, dipakai selamanya |
| Lampiran | Paket, periode, nominal, titimangsa | Per transaksi terverifikasi |

- **Titimangsa lampiran** = tanggal pembayaran terverifikasi (bukan `created_at`)
- **Tanda tangan** di lampiran memakai gambar yang sama (disalin)
- **ID Member** di dokumen: `NON MEMBERSHIP` untuk visit pertama, kode permanen setelah jadi member
- **PDF tidak disimpan** — digenerate saat diunduh, jadi bisa diunduh berulang tanpa makan storage

### Nomor member permanen

Disimpan di `aq_users.member_code`. Tetap sama walau perpanjang atau sempat kadaluwarsa.
`aq_memberships.member_code` tetap diisi (bukan unique lagi) untuk riwayat.

### Tabel `aq_member_documents`

| Kolom | Isi |
|---|---|
| `user_id`, `order_id`, `membership_id` | Relasi |
| `type` | `membership` / `visit` |
| `member_code_snapshot` | Kode saat dokumen dibuat (null = NON MEMBERSHIP) |
| `plan_name`, `period_start`, `period_end`, `amount` | Data paket |
| `issued_date` | Titimangsa (tanggal pembayaran) |
| `sequence` | Nomor dokumen berurutan per user |

## 6. Kartu member
- Komponen: `resources/views/components/member-card.blade.php`
- Dua sisi dengan animasi flip, QR berisi `member_code`
- **Kadaluwarsa**: kartu diredupkan (`grayscale + opacity`), badge "KADALUWARSA", CTA perpanjang
- **Unduh PNG**: `GET /member/kartu/download`
- **Unduh sisi belakang**: `GET /member/kartu/download-belakang`
- **Cetak PDF**: `GET /member/kartu/cetak`

### Format ID member

```
AQW + {YYMM} + {2 karakter acak} + {I/A}
```

| Bagian | Arti |
|---|---|
| `AQW` | Prefix tetap |
| `YYMM` | Tahun & bulan pembuatan (mis. `2612` = Desember 2026) |
| 2 karakter | Huruf besar atau angka acak |
| `I` / `A` | `I` = Ikhwan (laki-laki), `A` = Akhwat (perempuan) |

Contoh: `AQW2612K7I` (laki-laki), `AQW2612P3A` (perempuan).

Generator: `App\Support\MemberCode::generate($gender, $date)`.
Validasi format: `MemberCode::isValidFormat($code)`.

### Hasil unduhan identik dengan kartu di layar

`CardArtworkService` menggambar di atas artwork asli (`card-front-blank.webp`),
bukan membuat desain baru. Posisi QR dan nomor member memakai persentase yang
sama dengan CSS `.mcard-qr` dan `.mcard-code`:

| Elemen | left | top | width | height |
|---|---|---|---|---|
| QR | 59.273% | 25.059% | 23.948% | 37.765% |
| Nomor member | 52.104% | 67.294% | 38.287% | 11.882% |

Kalau posisi di CSS diubah, ubah juga konstanta `QR` dan `CODE` di
`app/Services/CardArtworkService.php`.

### Cetak PDF (sisi depan + belakang dalam 1 halaman)

- PDF dibuat manual tanpa dependency (`CardArtworkService::twoUpPdf()`).
- Ukuran A4 portrait (595.28 × 841.89 pt).
- **Kedua sisi bersebelahan di bagian atas halaman** (meniru tata letak kartu NPWP),
  bukan ditumpuk vertikal.
- Sudut kartu membulat, baik di PNG maupun di PDF (masker transparan + path Bezier).
- Gambar dikonversi ke JPEG (kualitas 92) di atas latar putih, lalu ditanam
  sebagai XObject `/DCTDecode`.
- QR PNG dirender manual dari matriks BaconQrCode (tidak butuh imagick).

## 7. Tiket visit

- Kartu terpisah berwarna hijau (`vpass`), bukan kartu member
- Berisi QR `checkin_code`, tanggal kunjungan, tombol unduh PNG & cetak PDF
- **Unduh PNG**: `GET /member/kartu/visit/{reference}/download`
- **Cetak PDF**: `GET /member/kartu/visit/{reference}/cetak`
- **Tidak ada reschedule** — tiket hanya berlaku pada tanggal kunjungan. Kalau lewat, tiket hangus.

## 8. Admin AQWA (project terpisah)

Admin AQWA ada di **sportainment-stagging** pada route `/admin/aqwa`.
Kedua project memakai database yang sama, jadi admin membaca/menulis tabel
`aq_*` langsung — **tidak ada API antar-project**.

Yang tersedia di admin:

| Modul | Fungsi |
|---|---|
| Presensi | Scan QR kamera, cari nomor member / tiket / HP / email, check-in & check-out |
| Membership | Daftar, detail, perpanjang, ubah status |
| Pesanan | Verifikasi pembayaran, tolak, detail |
| Member | Daftar, edit, reset password |
| Paket & Voucher | CRUD |
| Laporan | Presensi & pendapatan |
| Konten | Fasilitas, FAQ, hero, program, jam, metode bayar |

Dokumentasi lengkap: `sportainment-stagging/ADMIN-AQWA.md`.

## 9. Skema tambahan

Migrasi `0001_01_01_000013_add_attendance_v2_fields.php`:

| Tabel | Kolom |
|---|---|
| `aq_attendances` | `order_id`, `source`, `checked_in_by`, `checked_out_by` |
| `aq_checkin_tokens` | `token`, `purpose`, `expires_at`, `used_at`, `used_by` |

Migrasi `0001_01_01_000014_allow_multi_checkin_per_day.php`:

- Menghapus unique `user_id + date` (dulu memaksa satu check-in per hari)
- Menambah index `user_id + date` dan `order_id + checked_in_at`

`source`: `member` (mandiri), `visit`, `admin`, `qr`.

## 10. Konfigurasi

| Key | `.env` | Default | Fungsi |
|---|---|---|---|
| `aqwa.gym_qr_code` | `AQWA_GYM_QR_CODE` | `AQWA-GYM-GATE` | Fallback kode QR statis (nilai utama ada di `aq_settings`) |

## 11. Normalisasi nomor HP

Semua nomor HP disimpan dalam format **`08xxxxxxxxxx`**.

Helper: `App\Support\PhoneNumber`

| Method | Fungsi |
|---|---|
| `normalize($phone)` | `+6281347034086` → `081347034086`, `null` kalau tidak valid |
| `normalizeOrKeep($phone)` | Sama, tapi kembalikan nilai asli kalau tidak valid |
| `format($phone)` | `0813-4703-4086` |
| `toInternational($phone)` | `+6281347034086` |
| `toWhatsApp($phone)` | `6281347034086` (untuk `wa.me`) |

Diterapkan otomatis lewat **model hook** `saving` di `User` dan `AqwaUser`
(kolom `phone` dan `emergency_phone`), plus validasi `App\Rules\PhoneNumberRule`
di semua form (daftar, checkout, profil, admin).

Migrasi `0001_01_01_000015_normalize_phones_and_member_codes.php` menormalkan
data lama dan meregenerasi `member_code` ke format baru.

## 12. Yang belum dikerjakan

- Notifikasi WhatsApp saat check-in
- Apple/Google Wallet pass

<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\User;
use App\Services\MailService;
use App\Services\TripayFeeService;
use App\Services\TripayService;
use App\Services\UniqueCodeService;
use App\Services\VoucherService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly TripayService $tripay,
        private readonly TripayFeeService $fees,
        private readonly UniqueCodeService $uniqueCode,
        private readonly MailService $mail,
        private readonly VoucherService $vouchers,
    ) {}

    public function index(Request $request): View
    {
        $allPlans = Plan::purchasable()->get();

        // Paket PT dipisah: hanya muncul kalau user memilih "Ya, Pilih Paket PT".
        $plans = $allPlans->reject(fn ($p) => $p->is_pt)->values();
        $ptPlans = $allPlans->filter(fn ($p) => $p->is_pt)->values();

        $selected = $plans->firstWhere('code', $request->query('plan'))
            ?? $plans->firstWhere('is_popular')
            ?? $plans->first();

        $channels = $this->tripay->channels();

        // kelompokkan channel per kategori
        $grouped = ['va' => [], 'ewallet' => [], 'qris' => []];
        foreach ($channels as $channel) {
            $cat = $this->fees->categoryOf($channel);
            $grouped[$cat][] = $channel;
        }

        // metode pembayaran dari database
        $paymentMethods = PaymentMethod::visible()->get();

        // Tripay hanya dianggap siap kalau kredensial lengkap DAN ada channel
        $tripayReady = $this->tripay->isConfigured() && count($channels) > 0;

        // kalau tripay tidak siap, sembunyikan semua metode tripay
        if (! $tripayReady) {
            $paymentMethods = $paymentMethods->reject(fn ($m) => $m->is_tripay)->values();
        }

        $bankMethods = $paymentMethods->filter(fn ($m) => $m->is_bank)->values();
        $qrisMethods = $paymentMethods->filter(fn ($m) => $m->is_qris)->values();
        $tripayMethods = $paymentMethods->filter(fn ($m) => $m->is_tripay)->values();
        $cashMethods = $paymentMethods->filter(fn ($m) => $m->is_cash)->values();

        return view('checkout.index', [
            'plans' => $plans,
            'ptPlans' => $ptPlans,
            'selected' => $selected,
            'hasActivePt' => $request->user()
                ? app(\App\Services\PtService::class)->hasActivePackage($request->user())
                : false,
            'channels' => $channels,
            'groupedChannels' => $grouped,
            'tripayReady' => $tripayReady,
            'paymentMethods' => $paymentMethods,
            'bankMethods' => $bankMethods,
            'qrisMethods' => $qrisMethods,
            'tripayMethods' => $tripayMethods,
            'cashMethods' => $cashMethods,
            'manual' => config('aqwa.manual'),
            'qrisStatic' => config('aqwa.qris_static'),
            'feeBorneByMerchant' => $this->fees->borneByMerchant(),

            // Kode voucher yang dibawa dari halaman voucher member
            // (tombol "Pakai sekarang") supaya otomatis terisi & diterapkan.
            'prefillVoucher' => (string) $request->query('voucher', ''),
            'plansJson' => $plans->map(fn ($p) => [
                'code' => $p->code,
                'name' => $p->name,
                'months' => $p->duration_months,
                'days' => $p->duration_days,
                'type' => $p->type,
                'is_visit' => $p->is_visit,
                'duration_label' => $p->duration_label,
                'price' => $p->effective_price,
                'compare_price' => $p->normal_price,
                'discount_percent' => $p->discount_percent,
            ])->values(),
            'ptPlansJson' => $ptPlans->map(fn ($p) => [
                'code' => $p->code,
                'name' => $p->name,
                'sessions' => $p->session_count,
                'validity_months' => $p->validity_months,
                'duration_label' => $p->duration_label,
                'price' => $p->effective_price,
                'compare_price' => $p->normal_price,
                'discount_percent' => $p->discount_percent,
                'price_per_session' => $p->price_per_session,
            ])->values(),
            'operatingHoursJson' => $this->operatingHoursByDay(),
            'gymClosuresJson' => $this->gymClosuresForJs(),

            // Waktu server (Asia/Jakarta) supaya JS tidak memakai jam browser
            // yang bisa beda zona waktu dan menggeser tanggal kunjungan.
            'serverNowJson' => [
                'iso' => now('Asia/Jakarta')->toIso8601String(),
                'date' => now('Asia/Jakarta')->toDateString(),
                'day' => (int) now('Asia/Jakarta')->day,
                'minutes' => (int) now('Asia/Jakarta')->format('G') * 60 + (int) now('Asia/Jakarta')->format('i'),
                'closed_today' => $this->isClosedToday(),
            ],
        ]);
    }

    /**
     * Apakah gym sudah tutup hari ini (atau tidak buka sama sekali)?
     */
    protected function isClosedToday(): bool
    {
        $hours = app(\App\Services\OperatingHoursService::class);
        $info = $hours->forDate();

        if ($info['close'] === null) {
            return true;
        }

        return $hours->now()->gte($info['close']);
    }

    /**
     * Jam operasional per hari untuk JS checkout.
     * Indeks 0 = Senin ... 6 = Minggu.
     *
     * @return array<int, array{open:string,close:string,label:string}|null>
     */
    protected function operatingHoursByDay(): array
    {
        $rows = \App\Models\OperatingHour::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $out = [];

        for ($day = 0; $day <= 6; $day++) {
            $match = null;

            foreach ($rows as $row) {
                $days = is_array($row->days) ? array_map('intval', $row->days) : [];

                if ($days === [] || in_array($day, $days, true)) {
                    $match = $row;
                    break;
                }
            }

            $out[$day] = $match
                ? [
                    'open' => \App\Models\OperatingHour::normalizeTime($match->open_time) ?? '00:00',
                    'close' => \App\Models\OperatingHour::normalizeTime($match->close_time) ?? '00:00',
                    'label' => $match->label,
                ]
                : null;
        }

        return $out;
    }

    /**
     * Penutupan gym (libur / maintenance) untuk JS checkout.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function gymClosuresForJs(): array
    {
        return \App\Models\GymClosure::query()
            ->active()
            ->whereDate('end_date', '>=', now('Asia/Jakarta')->toDateString())
            ->orderBy('start_date')
            ->get()
            ->map(fn ($c) => [
                'title' => $c->title,
                'start' => $c->start_date?->format('Y-m-d'),
                'end' => $c->end_date?->format('Y-m-d'),
                'start_time' => $c->is_all_day ? null : $c->start_time,
                'end_time' => $c->is_all_day ? null : $c->end_time,
                'all_day' => (bool) $c->is_all_day,
            ])
            ->values()
            ->all();
    }

    /**
     * Cek voucher via AJAX (dipakai halaman checkout).
     *
     * Kolom yang sama dipakai untuk tiga hal:
     *  - kode voucher (potongan langsung)
     *  - kode referral (nomor HP / kode member pengajak)
     *  - NIK karyawan (KPK — Kredit Pembelanjaan Karyawan)
     */
    public function checkVoucher(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'plan' => ['required', 'exists:aq_mst_plans,code'],
        ]);

        $plan = Plan::purchasable()->where('code', $data['plan'])->firstOrFail();
        $user = $request->user();
        $employees = app(\App\Services\EmployeeService::class);

        // 0. NIK karyawan? Dicek lebih dulu karena bentuknya khas (Y + angka)
        //    dan tidak mungkin bentrok dengan kode voucher/referral.
        //
        //    Siapa pun yang mengetik NIK VALID boleh lanjut — termasuk karyawan
        //    yang baru pertama kali daftar dan belum punya relasi. NIK yang
        //    tidak valid tetap dijawab "Kode tidak ditemukan" supaya tidak
        //    membocorkan bahwa sistem mengenali format NIK.
        if ($employees->looksLikeNik($data['code'])) {
            $auth = $employees->authorize($data['code'], $user);

            if (! $auth['ok']) {
                // NIK tidak ada di HR / kontrak tidak aktif: samakan dengan
                // pesan kode tidak valid supaya tidak membocorkan mekanisme.
                $lookup = $employees->lookup($data['code']);

                $message = $lookup['ok']
                    ? $auth['message']
                    : 'Kode tidak ditemukan. Periksa kembali kode voucher atau referral kamu.';

                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            $employee = $auth['employee'];
            $isMonthly = $this->isMonthlyPlan($plan);

            // Kalau akun ini sudah terhubung ke NIK tersebut, hubungannya
            // sudah ditetapkan dan tidak perlu ditanyakan lagi. Admin yang
            // memperbaiki relasi kalau ada yang salah — member tidak perlu
            // checkout ulang.
            $existingLink = $auth['link'] ?? null;
            $needsRelation = $existingLink === null;

            return response()->json([
                'ok' => true,
                'kind' => 'kpk',
                'code' => $employees->normalizeNik($data['code']),
                'label' => 'KPK — '.($employee->nama ?? 'Karyawan'),
                'discount' => 0,
                'discount_text' => 'Rp0',
                'employee_name' => $employee->nama ?? null,
                'employee_email' => $auth['email'],
                'monthly_plan' => $isMonthly,
                'needs_relation' => $needsRelation,
                'existing_relation' => $existingLink?->relation,
                'existing_relation_label' => $existingLink?->relationLabel(),
                'link_status' => $existingLink?->status,
                'link_status_label' => $existingLink?->statusLabel(),
                'message' => $isMonthly
                    ? ($existingLink
                        ? 'NIK karyawan aktif. Hubungan tercatat: '.$existingLink->relationLabel()
                            .' ('.$existingLink->statusLabel().').'
                        : 'NIK karyawan aktif. Lengkapi hubungan kamu di bawah untuk verifikasi admin.')
                    : 'NIK karyawan aktif, tapi KPK hanya untuk paket 1 Bulan. Paket yang kamu pilih tidak bisa memakai KPK.',
            ]);
        }

        // 1. Coba sebagai kode voucher dulu.
        $result = $this->vouchers->validate($data['code'], $plan->effective_price, $user);

        if ($result['ok']) {
            return response()->json([
                'ok' => true,
                'kind' => 'voucher',
                'code' => $result['voucher']->code,
                'label' => $result['voucher']->label,
                'discount' => $result['discount'],
                'discount_text' => 'Rp'.number_format($result['discount'], 0, ',', '.'),
            ]);
        }

        // 2. Kalau bukan voucher, coba sebagai kode referral
        //    (nomor HP atau kode member).
        $referral = app(\App\Services\ReferralService::class)->resolve($data['code'], $user);

        if ($referral['ok']) {
            $referrer = $referral['user'];

            return response()->json([
                'ok' => true,
                'kind' => 'referral',
                'code' => $referrer->member_code ?: $referrer->phone,
                'label' => 'Referral '.$referrer->name,
                'discount' => 0,
                'discount_text' => 'Rp0',
                'message' => 'Kode referral dikenali. Voucher untuk '.$referrer->name
                    .' dikirim setelah pembayaranmu lunas.',
            ]);
        }

        // 3. Dua-duanya gagal: tampilkan pesan voucher (lebih relevan),
        //    kecuali kodenya jelas berbentuk kode member/nomor HP.
        $looksLikeReferral = preg_match('/^AQW/i', trim((string) $data['code']))
            || preg_match('/^(\+?62|0)8\d{7,}$/', preg_replace('/\D/', '', (string) $data['code']));

        $message = $looksLikeReferral
            ? $referral['message']
            : $result['message'];

        return response()->json(['ok' => false, 'message' => $message], 422);
    }

    /**
     * Apakah paket ini "1 Bulan" (satu-satunya paket yang boleh memakai KPK)?
     *
     * Dicek dari durasi, bukan dari kode paket, supaya tetap benar kalau
     * kode paketnya diubah admin.
     */
    protected function isMonthlyPlan(Plan $plan): bool
    {
        return ! $plan->is_visit && (int) $plan->duration_months === 1;
    }

    public function store(Request $request): RedirectResponse
    {
        // Normalisasi: kalau hanya 1 pilihan, form mengirim string bukan array
        foreach (['health_conditions', 'goals', 'preferred_times'] as $key) {
            $value = $request->input($key);
            if (is_string($value)) {
                $request->merge([$key => [$value]]);
            }
        }

        $data = $request->validate([
            'plan' => ['required', 'exists:aq_mst_plans,code'],
            'pt_plan' => ['nullable', 'exists:aq_mst_plans,code'],
            'payment_type' => ['required', 'in:tripay,manual,qris_static,cash'],
            'payment_method_code' => ['nullable', 'string', 'max:40'],
            'method' => ['nullable', 'string', 'max:40'],
            'voucher_code' => ['nullable', 'string', 'max:40'],

            // Deklarasi hubungan untuk KPK (wajib kalau memakai NIK).
            'employee_relation' => ['nullable', 'string', 'in:'.implode(',', array_keys(\App\Models\EmployeeLink::relationLabels()))],

            // Tanggal kunjungan hanya untuk paket visit (ditentukan sistem)
            'visit_date' => ['nullable', 'date'],

            'create_account' => ['nullable', 'boolean'],
            'name' => ['nullable', 'required_if:create_account,1', 'string', 'max:100'],
            'email' => ['nullable', 'required_if:create_account,1', 'email', 'max:150', 'unique:aq_users,email'],
            'phone' => ['nullable', 'required_if:create_account,1', 'string', 'max:20', new \App\Rules\PhoneNumberRule, new \App\Rules\UniquePhoneNumber],
            'gender' => ['nullable', 'required_if:create_account,1', 'in:ikhwan,akhwat'],
            'password' => ['nullable', 'required_if:create_account,1', 'string', 'min:8', 'confirmed'],

            // profil (wajib untuk akun baru)
            'weight_kg' => ['nullable', 'required_if:create_account,1', 'numeric', 'min:25', 'max:300'],
            'height_cm' => ['nullable', 'required_if:create_account,1', 'numeric', 'min:100', 'max:250'],
            'address' => ['nullable', 'required_if:create_account,1', 'string', 'max:500'],

            // kontak darurat (wajib)
            'emergency_name' => ['nullable', 'required_if:create_account,1', 'string', 'max:100'],
            'emergency_relation' => ['nullable', 'required_if:create_account,1', 'string', 'max:60'],
            'emergency_phone' => ['nullable', 'required_if:create_account,1', 'string', 'max:20', new \App\Rules\PhoneNumberRule],

            'health_conditions' => ['nullable', 'required_if:create_account,1', 'array', 'min:1'],
            'health_conditions.*' => ['string', 'in:riwayat_cedera,penyakit_jantung,asma,tidak_ada,lainnya'],
            'health_notes' => ['nullable', 'string', 'max:1000'],
            'on_medication' => ['nullable', 'required_if:create_account,1', 'boolean'],
            'activity_level' => ['nullable', 'required_if:create_account,1', 'in:pemula,menengah,lanjutan'],
            'goals' => ['nullable', 'required_if:create_account,1', 'array', 'min:1'],
            'goals.*' => ['string', 'in:turunkan_berat,ambah_massa,kebugaran,lainnya'],
            'goals_notes' => ['nullable', 'string', 'max:1000'],
            'preferred_times' => ['nullable', 'required_if:create_account,1', 'array', 'min:1'],
            'preferred_times.*' => ['string', 'in:pagi,siang,sore,malam'],
            'terms_accepted' => ['nullable', 'accepted_if:create_account,1'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk dulu.',
            'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar. Silakan masuk dulu.',
            'terms_accepted.accepted_if' => 'Kamu harus menyetujui aturan dan ketentuan AQWA Gym.',
            'emergency_name.required_if' => 'Nama kontak darurat wajib diisi.',
            'emergency_relation.required_if' => 'Hubungan kontak darurat wajib diisi.',
            'emergency_phone.required_if' => 'Nomor WhatsApp kontak darurat wajib diisi.',
        ]);

        $plan = Plan::purchasable()->where('code', $data['plan'])->firstOrFail();
        $user = $request->user();
        $isNewAccount = ! $user && $request->boolean('create_account');

        /*
        |------------------------------------------------------------------
        | Paket Personal Trainer (opsional, ikut di order yang sama).
        |
        | Aturan:
        |  - hanya untuk paket membership (bukan Per Visit)
        |  - tidak bisa digabung dengan KPK
        |  - tidak bisa digabung dengan voucher/referral (harga penuh)
        |  - diblokir kalau user masih punya paket PT aktif
        |------------------------------------------------------------------
        */
        $ptPlan = null;

        if (! empty($data['pt_plan'])) {
            $ptPlan = Plan::purchasable()->where('code', $data['pt_plan'])->first();

            if (! $ptPlan || ! $ptPlan->is_pt) {
                throw ValidationException::withMessages([
                    'pt_plan' => 'Paket Personal Trainer tidak ditemukan.',
                ]);
            }

            if ($plan->is_visit) {
                throw ValidationException::withMessages([
                    'pt_plan' => 'Paket Personal Trainer hanya bisa dibeli bersama paket membership, bukan Per Visit.',
                ]);
            }

            if (! empty($data['voucher_code'])) {
                throw ValidationException::withMessages([
                    'pt_plan' => 'KPK tidak bisa digabung dengan paket Personal Trainer. '
                        .'Selesaikan dulu checkout membership dengan KPK, lalu tambahkan paket PT '
                        .'di pesanan terpisah lewat menu Personal Trainer di area member.',
                ]);
            }

            // Cek paket PT aktif (hanya kalau user sudah ada).
            if ($user && app(\App\Services\PtService::class)->hasActivePackage($user)) {
                throw ValidationException::withMessages([
                    'pt_plan' => 'Kamu masih punya paket Personal Trainer yang aktif. Selesaikan dulu paket tersebut sebelum membeli yang baru.',
                ]);
            }
        }

        /*
        |------------------------------------------------------------------
        | Paket Per Visit: tanggal kunjungan ditentukan sistem.
        |
        | Aturan baru:
        |  - Tiket visit hanya berlaku pada hari pembelian.
        |  - Tidak bisa di-reschedule; kalau tidak datang, tiket hangus.
        |  - Harus sesuai jadwal ganjil/genap, jadi kalau hari ini tidak
        |    cocok, tanggal bergeser ke hari berikutnya yang cocok.
        |------------------------------------------------------------------
        */
        $visitDate = null;

        if ($plan->is_visit) {
            $gender = $user?->gender ?? ($data['gender'] ?? null);

            $parity = match ($gender) {
                'ikhwan' => 'odd',
                'akhwat' => 'even',
                default => null,
            };

            $today = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
            $visitDate = $today->copy();

            if ($parity !== null) {
                $isValid = $parity === 'odd'
                    ? $visitDate->day % 2 === 1
                    : $visitDate->day % 2 === 0;

                // Maksimal bergeser satu hari (besok), tidak pernah lusa.
                if (! $isValid) {
                    $visitDate->addDay();
                }
            }

            // Tiket visit hanya berguna kalau gym masih buka. Kalau tanggal
            // kunjungannya hari ini dan jam tutup sudah lewat, jangan biarkan
            // user membeli tiket yang langsung hangus.
            $hours = app(\App\Services\OperatingHoursService::class);
            $info = $hours->forDate();

            if ($info['close'] === null) {
                throw ValidationException::withMessages([
                    'plan' => 'Jadwal operasional belum diatur. Hubungi admin AQWA.',
                ]);
            }

            if ($visitDate->isToday() && $hours->now()->gte($info['close'])) {
                throw ValidationException::withMessages([
                    'plan' => 'Jam operasional hari ini sudah tutup ('.$info['closes_at'].'). '
                        .'Tiket Per Visit hanya berlaku pada hari pembelian, jadi tidak bisa dibeli sekarang. '
                        .'Silakan pilih paket membership, atau kembali besok.',
                ]);
            }

            $data['visit_date'] = $visitDate->toDateString();
        }

        if (! $user) {
            if (! $request->boolean('create_account')) {
                throw ValidationException::withMessages([
                    'email' => 'Buat akun dulu atau masuk, supaya membership tersimpan.',
                ]);
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'gender' => $data['gender'],
                'password' => Hash::make($data['password']),
                'password_set_at' => now(),
                'weight_kg' => $data['weight_kg'] ?? null,
                'height_cm' => $data['height_cm'] ?? null,
                'address' => $data['address'] ?? null,
                'emergency_name' => $data['emergency_name'] ?? null,
                'emergency_relation' => $data['emergency_relation'] ?? null,
                'emergency_phone' => $data['emergency_phone'] ?? null,
                'health_conditions' => $data['health_conditions'] ?? null,
                'health_notes' => $data['health_notes'] ?? null,
                'on_medication' => isset($data['on_medication']) ? (bool) $data['on_medication'] : null,
                'activity_level' => $data['activity_level'] ?? null,
                'goals' => $data['goals'] ?? null,
                'goals_notes' => $data['goals_notes'] ?? null,
                'preferred_times' => $data['preferred_times'] ?? null,
                'terms_accepted' => true,
                'terms_accepted_at' => now(),
                'terms_version' => 'v1.0',
                'profile_completed_at' => now(),
            ]);

            Auth::login($user);
            $request->session()->regenerate();
        }

        // Validasi kode sebelum transaksi.
        //
        // Kolom yang sama dipakai untuk tiga hal:
        //  - kode voucher (potongan langsung)
        //  - kode referral (nomor HP / kode member pengajak)
        //  - NIK karyawan (KPK — Kredit Pembelanjaan Karyawan)
        $voucher = null;
        $discount = 0;
        $referrer = null;
        $referralCode = null;
        $employee = null;
        $employeeNik = null;
        $employeeEmail = null;

        if (! empty($data['voucher_code'])) {
            $employees = app(\App\Services\EmployeeService::class);

            if ($employees->looksLikeNik($data['voucher_code'])) {
                // ---- KPK: NIK karyawan ----
                // Siapa pun yang mengetik NIK VALID boleh lanjut, termasuk
                // karyawan baru yang belum punya relasi. NIK tidak valid
                // dijawab sama seperti kode voucher salah.
                $auth = $employees->authorize($data['voucher_code'], $user);

                if (! $auth['ok']) {
                    $lookup = $employees->lookup($data['voucher_code']);

                    throw ValidationException::withMessages([
                        'voucher_code' => $lookup['ok']
                            ? $auth['message']
                            : 'Kode tidak ditemukan. Periksa kembali kode voucher atau referral kamu.',
                    ]);
                }

                // KPK hanya untuk paket 1 bulan dan tidak boleh digabung
                // dengan voucher/referral (ditanggung yayasan, harga penuh).
                if (! $this->isMonthlyPlan($plan)) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'KPK hanya berlaku untuk paket 1 Bulan. Paket yang kamu pilih tidak bisa memakai KPK.',
                    ]);
                }

                $employee = $auth['employee'];
                $employeeNik = $employees->normalizeNik($data['voucher_code']);
                $employeeEmail = $auth['email'];

                // Deklarasi hubungan wajib: sistem tidak lagi menebak
                // karyawan/keluarga dari urutan pendaftaran.
                $relation = (string) ($data['employee_relation'] ?? '');

                if ($relation === '') {
                    throw ValidationException::withMessages([
                        'employee_relation' => 'Pilih hubungan kamu dengan pemilik NIK (diri sendiri atau keluarga).',
                    ]);
                }

                // KPK selalu tunai di muka (tanpa payment gateway).
                $data['payment_type'] = 'cash';
                $data['payment_method_code'] = 'kpk';
                $data['employee_relation'] = $relation;
            } else {
                $check = $this->vouchers->validate($data['voucher_code'], $plan->effective_price, $user);

                if ($check['ok']) {
                    $voucher = $check['voucher'];
                    $discount = $check['discount'];
                } else {
                    // Bukan voucher: coba sebagai kode referral.
                    $referral = app(\App\Services\ReferralService::class)->resolve($data['voucher_code'], $user);

                    if (! $referral['ok']) {
                        throw ValidationException::withMessages(['voucher_code' => $check['message']]);
                    }

                    $referrer = $referral['user'];
                    $referralCode = trim((string) $data['voucher_code']);
                }
            }
        }

        $order = DB::transaction(function () use ($user, $plan, $ptPlan, $data, $voucher, $discount, $referrer, $referralCode, $employee, $employeeNik, $employeeEmail) {
            // 'manual', 'qris_static', dan 'cash' tidak memakai payment gateway.
            $isManual = in_array($data['payment_type'], ['manual', 'qris_static'], true);
            $isCash = $data['payment_type'] === 'cash';

            // Metode pembayaran dari database (opsional, untuk tampilan halaman pesanan).
            //
            // Untuk cash, kode metode HARUS 'cash' — jangan pakai $data['method']
            // karena input itu bisa berisi kode bank yang terlanjur terpilih di
            // accordion lain, sehingga pesanan tunai tercatat sebagai transfer.
            $methodCode = $data['payment_method_code'] ?? null;

            if ($isCash) {
                $methodCode = 'cash';
            }

            // KPK: metode selalu 'kpk', bukan 'cash', supaya rekap HCD bisa
            // memisahkan pembayaran tunai biasa dari potong gaji.
            if ($employeeNik !== null) {
                $methodCode = 'kpk';
            }

            $paymentMethod = $methodCode
                ? PaymentMethod::where('code', $methodCode)->first()
                : null;

            // voucher dipotong dulu, baru kode unik ditambahkan
            $ptAmount = $ptPlan ? (int) $ptPlan->effective_price : 0;
            $afterDiscount = max(0, $plan->effective_price - $discount) + $ptAmount;
            $code = $isManual ? $this->uniqueCode->generate() : null;
            $total = $isManual
                ? $this->uniqueCode->totalWithCode($afterDiscount, $code)
                : $afterDiscount;

            $order = Order::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'pt_plan_id' => $ptPlan?->id,
                'pt_amount' => $ptAmount,
                'visit_date' => $plan->is_visit ? ($data['visit_date'] ?? null) : null,
                'voucher_id' => $voucher?->id,
                'voucher_code' => $voucher?->code,
                'payment_type' => $data['payment_type'],
                'base_amount' => $plan->effective_price + $ptAmount,
                'discount' => $discount,
                'unique_code' => $code,
                'amount' => $afterDiscount,
                'fee' => 0,
                'total' => $total,
                'status' => 'unpaid',
                'payment_method' => $methodCode,
                'employee_nik' => $employeeNik,
                'employee_name' => $employee->nama ?? null,
                'employee_email' => $employeeEmail,
                // Periode tagihan KPK: bulan saat pesanan dibuat. Dipakai
                // untuk rekap setoran bulanan ke HCD.
                'kpk_period' => $employeeNik !== null ? now('Asia/Jakarta')->format('Y-m') : null,
                'expires_at' => $isCash
                    ? null
                    : now()->addHours((int) config('aqwa.manual.expires_hours', 24)),
                'meta' => $paymentMethod ? ['payment_method_code' => $paymentMethod->code] : null,
            ]);

            // Hubungkan akun ke NIK supaya kuota 2 akun per NIK terjaga.
            // Relasi baru berstatus pending sampai admin menyetujui.
            if ($employeeNik !== null) {
                app(\App\Services\EmployeeService::class)->link(
                    $user,
                    $employeeNik,
                    $employee,
                    $employeeEmail,
                    (string) ($data['employee_relation'] ?? 'self'),
                );
            }

            if ($voucher) {
                $this->vouchers->consume($voucher);
            }

            // Catat referral (status pending, voucher diberikan saat lunas).
            if ($referrer) {
                app(\App\Services\ReferralService::class)->attachToOrder($order, $referrer, (string) $referralCode);
            }

            if (! $isManual && ! $isCash) {
                if (! $this->tripay->isConfigured()) {
                    throw ValidationException::withMessages([
                        'payment_type' => 'Payment gateway belum aktif. Pilih Transfer Manual atau hubungi admin.',
                    ]);
                }

                if (empty($data['method'])) {
                    throw ValidationException::withMessages([
                        'method' => 'Pilih channel pembayaran dulu (Virtual Account, E-Wallet, atau QRIS).',
                    ]);
                }

                $channel = collect($this->tripay->channels())->firstWhere('code', $data['method']);
                $category = $channel ? $this->fees->categoryOf($channel) : 'va';
                $adminFee = $this->fees->borneByMerchant()
                    ? $this->fees->feeFor($category, $afterDiscount, $data['method'])
                    : 0;

                $order->update([
                    'fee' => $adminFee,
                    'total' => $afterDiscount + $adminFee,
                ]);

                $callbackUrl = config('aqwa.tripay.callback_url');
                $isPublicCallback = $callbackUrl && ! str_contains($callbackUrl, 'localhost')
                    && ! str_contains($callbackUrl, '127.0.0.1')
                    && str_starts_with($callbackUrl, 'https://');

                $payload = [
                    'method' => $data['method'],
                    'merchant_ref' => $order->reference,
                    'amount' => $afterDiscount,
                    'customer_name' => $user->name,
                    'customer_email' => $user->email,
                    'customer_phone' => $user->phone ?? '08000000000',
                    'order_items' => array_values(array_filter([
                        [
                            'sku' => $plan->code,
                            'name' => 'Membership '.$plan->name,
                            'price' => max(0, $plan->effective_price - $discount),
                            'quantity' => 1,
                        ],
                        $ptPlan ? [
                            'sku' => $ptPlan->code,
                            'name' => 'Personal Trainer '.$ptPlan->name,
                            'price' => $ptAmount,
                            'quantity' => 1,
                        ] : null,
                    ])),
                    'return_url' => route('dashboard'),
                    'expired_time' => now()->addDay()->timestamp,
                    'signature' => '',
                ];

                if ($isPublicCallback) {
                    $payload['callback_url'] = $callbackUrl;
                }

                $result = $this->tripay->createTransaction($payload);

                if (! $result['success']) {
                    throw ValidationException::withMessages([
                        'method' => 'Gagal membuat transaksi: '.($result['message'] ?? 'channel tidak tersedia').'. Pilih channel lain atau gunakan Transfer Manual.',
                    ]);
                }

                $order->update([
                    'tripay_reference' => $result['data']['reference'] ?? null,
                    'checkout_url' => $result['data']['checkout_url'] ?? null,
                    'fee' => $result['data']['fee_customer'] ?? $adminFee,
                    'total' => $result['data']['total_amount'] ?? $order->total,
                ]);
            }

            return $order;
        });

        app(\App\Services\NotificationService::class)->orderCreated($order);

        // KPK: beri tahu email karyawan bahwa NIK-nya dipakai mendaftar.
        if ($order->is_kpk) {
            app(\App\Services\NotificationService::class)->employeeNikUsed($order);
        }

        if ($order->checkout_url) {
            return redirect()->away($order->checkout_url);
        }

        return redirect()->route('checkout.show', $order->reference);
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load('plan', 'user', 'orderPayments');

        // metode pembayaran yang dipakai pesanan ini (dari database)
        $methodCode = $order->meta['payment_method_code'] ?? null;
        $paymentMethod = $methodCode
            ? PaymentMethod::where('code', $methodCode)->first()
            : null;

        // fallback sesuai tipe pembayaran pesanan
        if (! $paymentMethod) {
            $fallbackType = match ($order->payment_type) {
                'qris_static' => PaymentMethod::TYPE_QRIS,
                'cash' => PaymentMethod::TYPE_CASH,
                default => PaymentMethod::TYPE_BANK,
            };

            $paymentMethod = PaymentMethod::where('type', $fallbackType)
                ->orderBy('sort_order')
                ->first();
        }

        return view('checkout.show', [
            'order' => $order,
            'paymentMethod' => $paymentMethod,
            'manual' => config('aqwa.manual'),
            'qrisStatic' => config('aqwa.qris_static'),
        ]);
    }

    /**
     * Verifikasi pembayaran tunai di tempat (dipakai admin/resepsionis).
     *
     * Admin memasukkan:
     *  - nominal diterima (bisa beda dari total tagihan, mis. tanpa kode unik)
     *  - tanggal transaksi masuk (patokan tanggal membership, bukan tanggal verifikasi)
     */
    public function verifyCash(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->payment_type === 'cash', 404);

        // Hanya admin AQWA atau pemilik pesanan (mode demo lokal) yang boleh verifikasi.
        $user = $request->user();
        $isOwner = $user && (int) $order->user_id === (int) $user->id;
        $isAdmin = $user && (bool) $user->is_admin;

        abort_unless($isAdmin || ($isOwner && app()->environment('local')), 403);

        if ($order->status === 'paid') {
            return back()->with('status', 'Pesanan ini sudah lunas.');
        }

        $data = $request->validate([
            'verified_by_name' => ['required', 'string', 'max:100'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'verified_by_name.required' => 'Nama petugas verifikasi wajib diisi.',
            'paid_amount.integer' => 'Nominal diterima harus berupa angka.',
            'payment_date.date' => 'Tanggal transaksi tidak valid.',
        ]);

        // Default: nominal diterima = total tagihan, tanggal = hari ini.
        $paidAmount = (int) ($data['paid_amount'] ?? $order->total);
        $paymentDate = isset($data['payment_date'])
            ? \Carbon\Carbon::parse($data['payment_date'], 'Asia/Jakarta')->startOfDay()
            : \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();

        // Catatan otomatis kalau nominal beda.
        $amountNote = null;

        if ($paidAmount !== (int) $order->total) {
            $diff = $paidAmount - (int) $order->total;
            $amountNote = 'Nominal diterima Rp '.number_format($paidAmount, 0, ',', '.')
                .' (selisih '.($diff > 0 ? '+' : '−').'Rp '.number_format(abs($diff), 0, ',', '.').')';
        }

        DB::transaction(function () use ($order, $data, $paidAmount, $paymentDate, $amountNote) {
            $order->update([
                'verified_by_name' => $data['verified_by_name'],
                'admin_note' => $data['note'] ?? $order->admin_note,
                'paid_amount' => $paidAmount,
                'payment_date' => $paymentDate->toDateString(),
                'amount_note' => $amountNote,
            ]);

            $this->activate($order, $paymentDate);

            $order->payments()->create([
                'provider' => 'cash',
                'provider_reference' => 'CASH-'.$order->reference,
                'method' => 'cash',
                'amount' => $order->amount,
                'fee_merchant' => 0,
                'fee_customer' => 0,
                'total_fee' => 0,
                'amount_received' => $paidAmount,
                'status' => 'paid',
                'raw_payload' => [
                    'source' => 'cash',
                    'verified_by' => $data['verified_by_name'],
                    'payment_date' => $paymentDate->toDateString(),
                    'amount_note' => $amountNote,
                ],
                'paid_at' => $paymentDate,
            ]);

            // Arsip lampiran dokumen untuk transaksi ini.
            app(\App\Services\MemberDocumentService::class)->recordForOrder($order, $paymentDate);
        });

        $order->load('user', 'plan');

        if ($order->user) {
            app(\App\Services\NotificationService::class)->paymentVerified(
                $order,
                $order->user->activeMembership()->first()
            );
        }

        $message = 'Pembayaran terverifikasi. Membership aktif mulai '
            .$paymentDate->translatedFormat('d F Y').'.';

        if ($amountNote) {
            $message .= ' '.$amountNote.'.';
        }

        return back()->with('status', $message);
    }

    /**
     * User menandai "Saya sudah bayar" + upload bukti (opsional).
     */
    public function claimPaid(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);

        if ($order->status === 'paid') {
            return back()->with('status', 'Pesanan ini sudah lunas.');
        }

        $data = $request->validate([
            'proof' => ['nullable', 'image', 'max:4096', 'mimes:jpg,jpeg,png,webp'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $path = $order->proof_path;

        if ($request->hasFile('proof')) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = $request->file('proof')->store('payment-proofs', 'public');
        }

        $order->update([
            'proof_path' => $path,
            'claimed_paid_at' => now(),
            'admin_note' => $data['note'] ?? $order->admin_note,
        ]);

        app(\App\Services\NotificationService::class)->paymentClaimed($order);

        return back()->with('status', 'Terima kasih! Konfirmasi pembayaranmu sudah kami terima dan akan diverifikasi admin.');
    }

    /**
     * Aktifkan membership setelah pembayaran lunas.
     *
     * Aturan:
     * - Tanggal mulai = tanggal pembayaran terverifikasi (bukan pilihan user).
     * - 1 bulan = 30 hari.
     * - Paket "visit" tidak membuat membership, hanya pass kunjungan.
     * - Kalau user masih punya membership aktif, masa aktif ditumpuk
     *   (mulai setelah membership lama habis) — menambah kuota.
     * - Nomor member permanen disimpan di aq_users.member_code dan dipakai ulang
     *   untuk semua perpanjangan.
     */
    public function activate(Order $order, ?\Carbon\Carbon $paidAt = null): ?Membership
    {
        $paidAt = ($paidAt ?? \Carbon\Carbon::now('Asia/Jakarta'))->copy();

        $order->update([
            'status' => 'paid',
            'paid_at' => $paidAt,
            'verified_at' => \Carbon\Carbon::now('Asia/Jakarta'),
        ]);

        $plan = $order->plan;
        $user = $order->user;

        if (! $plan || ! $user) {
            return null;
        }

        // Paket per kunjungan: tidak membuat membership.
        if ($plan->is_visit) {
            return null;
        }

        $durationDays = $plan->duration_days;

        // Cari membership aktif terakhir milik user ini.
        $aktif = Membership::query()
            ->where('user_id', $order->user_id)
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', $paidAt->toDateString())
            ->orderByDesc('ends_at')
            ->first();

        if ($aktif) {
            // Tumpuk: mulai sehari setelah membership lama berakhir.
            $startsAt = $aktif->ends_at->copy()->addDay();
        } else {
            $startsAt = $paidAt->copy()->startOfDay();
        }

        $endsAt = $startsAt->copy()->addDays($durationDays);

        // Nomor member permanen: pakai yang sudah ada, atau buat baru sekali.
        $memberCode = $user->permanentMemberCode();

        if (! $memberCode) {
            $memberCode = \App\Support\MemberCode::generate($user->gender, $paidAt);

            $user->update(['member_code' => $memberCode]);
        }

        return Membership::create([
            'user_id' => $order->user_id,
            'plan_id' => $plan->id,
            'order_id' => $order->id,
            'member_code' => $memberCode,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'duration_days' => $durationDays,
            'status' => 'active',
        ]);
    }
}

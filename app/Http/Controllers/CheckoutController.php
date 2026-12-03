<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Order;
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
        $plans = Plan::active()->get();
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

        return view('checkout.index', [
            'plans' => $plans,
            'selected' => $selected,
            'channels' => $channels,
            'groupedChannels' => $grouped,
            'tripayReady' => $this->tripay->isConfigured(),
            'manual' => config('aqwa.manual'),
            'feeBorneByMerchant' => $this->fees->borneByMerchant(),
            'plansJson' => $plans->map(fn ($p) => [
                'code' => $p->code,
                'name' => $p->name,
                'months' => $p->duration_months,
                'price' => $p->price,
            ])->values(),
        ]);
    }

    /**
     * Cek voucher via AJAX (dipakai halaman checkout).
     */
    public function checkVoucher(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'plan' => ['required', 'exists:aq_plans,code'],
        ]);

        $plan = Plan::where('code', $data['plan'])->firstOrFail();
        $result = $this->vouchers->validate($data['code'], $plan->price, $request->user());

        if (! $result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['message']], 422);
        }

        return response()->json([
            'ok' => true,
            'code' => $result['voucher']->code,
            'label' => $result['voucher']->label,
            'discount' => $result['discount'],
            'discount_text' => 'Rp'.number_format($result['discount'], 0, ',', '.'),
        ]);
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
            'plan' => ['required', 'exists:aq_plans,code'],
            'payment_type' => ['required', 'in:tripay,manual'],
            'method' => ['nullable', 'string', 'max:40'],
            'voucher_code' => ['nullable', 'string', 'max:40'],

            'create_account' => ['nullable', 'boolean'],
            'name' => ['nullable', 'required_if:create_account,1', 'string', 'max:100'],
            'email' => ['nullable', 'required_if:create_account,1', 'email', 'max:150', 'unique:aq_users,email'],
            'phone' => ['nullable', 'required_if:create_account,1', 'string', 'max:20', 'unique:aq_users,phone'],
            'gender' => ['nullable', 'required_if:create_account,1', 'in:ikhwan,akhwat'],
            'password' => ['nullable', 'required_if:create_account,1', 'string', 'min:8', 'confirmed'],

            // profil (wajib untuk akun baru)
            'weight_kg' => ['nullable', 'required_if:create_account,1', 'numeric', 'min:25', 'max:300'],
            'height_cm' => ['nullable', 'required_if:create_account,1', 'numeric', 'min:100', 'max:250'],
            'address' => ['nullable', 'required_if:create_account,1', 'string', 'max:500'],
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
            'preferred_start_date' => ['nullable', 'required_if:create_account,1', 'date', 'after_or_equal:today'],
            'terms_accepted' => ['nullable', 'accepted_if:create_account,1'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk dulu.',
            'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar. Silakan masuk dulu.',
            'terms_accepted.accepted_if' => 'Kamu harus menyetujui aturan dan ketentuan AQWA Gym.',
        ]);

        $plan = Plan::where('code', $data['plan'])->firstOrFail();
        $user = $request->user();
        $isNewAccount = ! $user && $request->boolean('create_account');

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
                'weight_kg' => $data['weight_kg'] ?? null,
                'height_cm' => $data['height_cm'] ?? null,
                'address' => $data['address'] ?? null,
                'health_conditions' => $data['health_conditions'] ?? null,
                'health_notes' => $data['health_notes'] ?? null,
                'on_medication' => isset($data['on_medication']) ? (bool) $data['on_medication'] : null,
                'activity_level' => $data['activity_level'] ?? null,
                'goals' => $data['goals'] ?? null,
                'goals_notes' => $data['goals_notes'] ?? null,
                'preferred_times' => $data['preferred_times'] ?? null,
                'preferred_start_date' => $data['preferred_start_date'] ?? null,
                'terms_accepted' => true,
                'terms_accepted_at' => now(),
                'terms_version' => 'v1.0',
                'profile_completed_at' => now(),
            ]);

            Auth::login($user);
            $request->session()->regenerate();
        }

        // validasi voucher sebelum transaksi
        $voucher = null;
        $discount = 0;

        if (! empty($data['voucher_code'])) {
            $check = $this->vouchers->validate($data['voucher_code'], $plan->price, $user);

            if (! $check['ok']) {
                throw ValidationException::withMessages(['voucher_code' => $check['message']]);
            }

            $voucher = $check['voucher'];
            $discount = $check['discount'];
        }

        $order = DB::transaction(function () use ($user, $plan, $data, $voucher, $discount) {
            $isManual = $data['payment_type'] === 'manual';

            // voucher dipotong dulu, baru kode unik ditambahkan
            $afterDiscount = max(0, $plan->price - $discount);
            $code = $isManual ? $this->uniqueCode->generate() : null;
            $total = $isManual
                ? $this->uniqueCode->totalWithCode($afterDiscount, $code)
                : $afterDiscount;

            $order = Order::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'voucher_id' => $voucher?->id,
                'voucher_code' => $voucher?->code,
                'payment_type' => $data['payment_type'],
                'base_amount' => $plan->price,
                'discount' => $discount,
                'unique_code' => $code,
                'amount' => $afterDiscount,
                'fee' => 0,
                'total' => $total,
                'status' => 'unpaid',
                'payment_method' => $data['method'] ?? null,
                'expires_at' => now()->addHours((int) config('aqwa.manual.expires_hours', 24)),
            ]);

            if ($voucher) {
                $this->vouchers->consume($voucher);
            }

            if (! $isManual) {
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
                    'order_items' => [[
                        'sku' => $plan->code,
                        'name' => 'Membership '.$plan->name,
                        'price' => $afterDiscount,
                        'quantity' => 1,
                    ]],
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

        if ($order->checkout_url) {
            $this->mail->send($user, new \App\Mail\OrderCreatedMail($order->load('user', 'plan')), 'order-created');

            return redirect()->away($order->checkout_url);
        }

        $this->mail->send($user, new \App\Mail\OrderCreatedMail($order->load('user', 'plan')), 'order-created');

        return redirect()->route('checkout.show', $order->reference);
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        return view('checkout.show', [
            'order' => $order->load('plan'),
            'manual' => config('aqwa.manual'),
        ]);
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

        return back()->with('status', 'Terima kasih! Konfirmasi pembayaranmu sudah kami terima dan akan diverifikasi admin.');
    }

    /**
     * Aktifkan membership setelah pembayaran lunas.
     * Tanggal mulai mengikuti pilihan user saat pendaftaran (kalau masih di depan),
     * kalau sudah lewat dipakai hari ini.
     */
    public function activate(Order $order): Membership
    {
        $order->update(['status' => 'paid', 'paid_at' => now(), 'verified_at' => now()]);

        $plan = $order->plan;
        $user = $order->user;

        $preferred = $user?->preferred_start_date;
        $startsAt = ($preferred && $preferred->isFuture()) ? $preferred->copy() : now()->startOfDay();
        $endsAt = $startsAt->copy()->addMonths($plan->duration_months);

        $membership = Membership::create([
            'user_id' => $order->user_id,
            'plan_id' => $plan->id,
            'member_code' => 'AQW-'.Str::upper(Str::random(8)),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'active',
        ]);

        return $membership;
    }
}

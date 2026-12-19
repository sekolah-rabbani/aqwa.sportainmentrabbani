<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PtPackage;
use App\Models\PtTrainer;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo untuk admin.
 *
 * Dipakai superadmin & admin utama untuk mencoba / mendemonstrasikan
 * area member AQWA ke pelanggan. Akun ini:
 *  - is_admin = 1  -> lolos gerbang kelengkapan data
 *  - is_demo  = 1  -> dikecualikan dari semua rekap & laporan
 *
 * Data contoh (membership, pesanan, paket PT) dibuat supaya halaman
 * member terlihat hidup saat didemokan.
 */
class DemoAccountSeeder extends Seeder
{
    public const PASSWORD = 'DemoAqwa2026!';

    /**
     * @var array<int, array{name: string, email: string, gender: string, role: string}>
     */
    protected array $accounts = [
        [
            'name' => 'Demo Superadmin',
            'email' => 'superadmin@aqwa.local',
            'gender' => 'ikhwan',
            'role' => 'Superadmin',
        ],
        [
            'name' => 'Demo Admin Utama',
            'email' => 'adminutama@aqwa.local',
            'gender' => 'akhwat',
            'role' => 'Admin Utama',
        ],
    ];

    public function run(): void
    {
        foreach ($this->accounts as $account) {
            $this->createAccount($account);
        }
    }

    /**
     * @param  array{name: string, email: string, gender: string, role: string}  $account
     */
    protected function createAccount(array $account): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $user = User::updateOrCreate(
            ['email' => $account['email']],
            [
                'name' => $account['name'],
                'phone' => $account['gender'] === 'ikhwan' ? '081200000101' : '081200000102',
                'gender' => $account['gender'],
                'password' => Hash::make(self::PASSWORD),
                'is_admin' => true,
                'is_demo' => true,
                'email_verified_at' => $now,
                'phone_verified_at' => $now,
                'profile_completed_at' => $now,
                'password_set_at' => $now,
                'created_by_admin' => 'Seeder',
                // Profil lengkap supaya halaman profil tidak kosong.
                'birth_date' => $account['gender'] === 'ikhwan' ? '1995-03-12' : '1997-08-21',
                'weight_kg' => $account['gender'] === 'ikhwan' ? 72 : 58,
                'height_cm' => $account['gender'] === 'ikhwan' ? 172 : 160,
                'address' => 'Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung',
                'emergency_name' => $account['gender'] === 'ikhwan' ? 'Siti Aminah' : 'Ahmad Fauzi',
                'emergency_relation' => $account['gender'] === 'ikhwan' ? 'Istri' : 'Suami',
                'emergency_phone' => $account['gender'] === 'ikhwan' ? '081200000201' : '081200000202',
                'health_conditions' => ['tidak_ada'],
                'on_medication' => false,
                'activity_level' => 'menengah',
                'goals' => ['kebugaran', 'ambah_massa'],
                'preferred_times' => ['pagi', 'sore'],
                'terms_accepted' => true,
                'terms_accepted_at' => $now,
                'terms_version' => 'v1.0',
            ],
        );

        // Tanda tangan + foto supaya dokumen dianggap lengkap.
        if (! $user->signature_path) {
            $user->forceFill([
                'signature_path' => 'assets/img/aqwa/demo/signature.png',
                'signature_signed_at' => $now,
            ])->save();
        }

        if (! $user->member_photo_path) {
            $user->forceFill([
                'member_photo_path' => 'assets/img/aqwa/demo/photo.png',
                'member_photo_at' => $now,
                'documents_completed_at' => $now,
            ])->save();
        }

        $this->seedMembership($user, $now);
        $this->seedPtPackage($user, $now);

        $this->command?->info('Akun demo: '.$account['email'].' ('.$account['role'].')');
    }

    /**
     * Membership aktif + 2 pesanan lunas supaya riwayat terlihat.
     */
    protected function seedMembership(User $user, Carbon $now): void
    {
        $plan = Plan::where('code', 'half_year')->first() ?? Plan::first();

        if (! $plan) {
            return;
        }

        $starts = $now->copy()->subDays(20)->startOfDay();
        $ends = $starts->copy()->addDays(180);

        // Pesanan lama (lunas) sebagai riwayat.
        $oldOrder = Order::firstOrCreate(
            ['reference' => 'DEMO-'.$user->id.'-OLD'],
            [
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'payment_type' => 'manual',
                'base_amount' => $plan->effective_price,
                'discount' => 0,
                'amount' => $plan->effective_price,
                'fee' => 0,
                'total' => $plan->effective_price,
                'status' => 'paid',
                'payment_method' => 'bca_syariah',
                'paid_at' => $starts,
                'payment_date' => $starts->toDateString(),
                'paid_total' => $plan->effective_price,
                'payment_status' => 'paid',
            ],
        );

        Membership::updateOrCreate(
            ['order_id' => $oldOrder->id],
            [
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'member_code' => $user->permanentMemberCode() ?? 'AQWDEMO'.$user->id,
                'starts_at' => $starts->toDateString(),
                'ends_at' => $ends->toDateString(),
                'duration_days' => 180,
                'status' => 'active',
                'source' => 'admin',
                'created_by' => 'Seeder',
            ],
        );
    }

    /**
     * Paket PT aktif dengan 1 sesi terjadwal.
     */
    protected function seedPtPackage(User $user, Carbon $now): void
    {
        $plan = Plan::where('code', 'pt_6')->first();

        if (! $plan) {
            return;
        }

        $trainer = PtTrainer::where('gender', $user->gender)->where('is_active', true)->first();

        $package = PtPackage::firstOrCreate(
            ['user_id' => $user->id, 'package_name' => $plan->name],
            [
                'plan_id' => $plan->id,
                'trainer_id' => $trainer?->id,
                'total_sessions' => $plan->session_count,
                'used_sessions' => 1,
                'session_duration_minutes' => $plan->session_duration_minutes ?: 60,
                'starts_at' => $now->copy()->subDays(10)->toDateString(),
                'expires_at' => $now->copy()->addMonths(3)->toDateString(),
                'status' => PtPackage::STATUS_ACTIVE,
                'assigned_at' => $now,
                'assigned_by' => 'Seeder',
            ],
        );

        // Satu sesi selesai + satu sesi terjadwal.
        $done = $now->copy()->subDays(5)->startOfDay();
        $next = $now->copy()->addDays(3)->startOfDay();

        // Sesuaikan paritas gender.
        while (! $user->canAttendOn($next)) {
            $next->addDay();
        }

        \App\Models\PtSession::firstOrCreate(
            ['pt_package_id' => $package->id, 'session_no' => 1],
            [
                'user_id' => $user->id,
                'trainer_id' => $trainer?->id,
                'session_date' => $done->toDateString(),
                'start_time' => '10:00',
                'end_time' => '11:00',
                'duration_minutes' => 60,
                'sessions_used' => 1,
                'status' => \App\Models\PtSession::STATUS_DONE,
                'checked_in_at' => $done->copy()->setTime(10, 0),
                'checked_out_at' => $done->copy()->setTime(11, 0),
                'checked_in_by' => 'Seeder',
                'checked_out_by' => 'Seeder',
                'trainer_note' => 'Sesi perkenalan & pengukuran awal',
                'created_by' => 'Seeder',
            ],
        );

        \App\Models\PtSession::firstOrCreate(
            ['pt_package_id' => $package->id, 'session_no' => 2],
            [
                'user_id' => $user->id,
                'trainer_id' => $trainer?->id,
                'session_date' => $next->toDateString(),
                'start_time' => '10:00',
                'end_time' => '11:00',
                'duration_minutes' => 60,
                'sessions_used' => 1,
                'status' => \App\Models\PtSession::STATUS_SCHEDULED,
                'created_by' => 'Seeder',
            ],
        );
    }
}

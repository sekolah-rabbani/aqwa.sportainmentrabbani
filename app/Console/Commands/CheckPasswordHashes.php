<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Deteksi (dan perbaiki) password yang tersimpan bukan sebagai hash bcrypt.
 *
 * Kasus nyata: baris aq_users berisi placeholder seperti
 * "$2y$12$REPLACE_WITH_BCRYPT_HASH_OF_DemoAqwa2026!" sehingga login
 * melempar RuntimeException dari BcryptHasher.
 */
class CheckPasswordHashes extends Command
{
    protected $signature = 'aqwa:check-password-hashes
                            {--fix-demo : Set password akun demo ke password standar seeder}
                            {--reset= : Password baru untuk semua akun yang rusak}';

    protected $description = 'Periksa password aq_users yang bukan hash bcrypt valid';

    public function handle(): int
    {
        $broken = [];

        User::query()
            ->select(['id', 'email', 'password', 'is_demo'])
            ->orderBy('id')
            ->chunk(200, function ($users) use (&$broken) {
                foreach ($users as $user) {
                    $hash = (string) $user->password;

                    if ($hash === '' || password_get_info($hash)['algoName'] !== 'bcrypt') {
                        $broken[] = $user;
                    }
                }
            });

        if ($broken === []) {
            $this->info('Semua password di aq_users memakai hash bcrypt yang valid.');

            return self::SUCCESS;
        }

        $this->warn(count($broken).' akun punya password tidak valid:');
        $this->table(
            ['ID', 'Email', 'Demo', 'Isi kolom password'],
            array_map(fn (User $u) => [
                $u->id,
                $u->email,
                $u->is_demo ? 'ya' : 'tidak',
                mb_substr((string) $u->password, 0, 45),
            ], $broken),
        );

        $resetTo = $this->option('reset');

        if ($resetTo !== null) {
            $ids = array_map(fn (User $u) => $u->id, $broken);

            User::whereIn('id', $ids)->update(['password' => Hash::make($resetTo)]);

            $this->info('Password '.count($ids).' akun direset.');

            return self::SUCCESS;
        }

        if ($this->option('fix-demo')) {
            $fixed = 0;

            foreach ($broken as $user) {
                if (! $user->is_demo) {
                    continue;
                }

                $user->forceFill([
                    'password' => Hash::make(\Database\Seeders\DemoAccountSeeder::PASSWORD),
                    'password_set_at' => now('Asia/Jakarta'),
                ])->save();

                $fixed++;
            }

            $this->info($fixed.' akun demo diperbaiki.');

            return self::SUCCESS;
        }

        $this->line('Jalankan ulang dengan --fix-demo atau --reset="PasswordBaru" untuk memperbaiki.');

        return self::FAILURE;
    }
}

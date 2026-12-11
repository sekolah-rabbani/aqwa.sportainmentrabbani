<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call([
            PlanSeeder::class,
            VoucherSeeder::class,
            HeroSlideSeeder::class,
            OperatingHourSeeder::class,
            FacilitySeeder::class,
            ProgramSeeder::class,
            FaqSeeder::class,
            PaymentMethodSeeder::class,
        ]);
    }
}

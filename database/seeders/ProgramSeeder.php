<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            [
                'name' => 'Strength',
                'description' => 'Fokus squat, bench, dan deadlift untuk menaikkan angka beban secara bertahap.',
                'sort_order' => 1,
                'items' => [
                    ['activity' => 'Paused Bench Press', 'reps' => '3 × 5'],
                    ['activity' => 'Back Squat', 'reps' => '3 × 5'],
                    ['activity' => 'Barbell Row', 'reps' => '3 × 8'],
                    ['activity' => 'Plank', 'reps' => '3 × 30 detik'],
                ],
            ],
            [
                'name' => 'Hypertrophy',
                'description' => 'Volume latihan untuk menambah massa otot dengan progres beban yang terukur.',
                'sort_order' => 2,
                'items' => [
                    ['activity' => 'Incline Press', 'reps' => '4 × 8–10'],
                    ['activity' => 'Lat Pulldown', 'reps' => '4 × 8–10'],
                    ['activity' => 'Leg Press', 'reps' => '3 × 10–12'],
                    ['activity' => 'Cable Fly', 'reps' => '3 × 12'],
                ],
            ],
            [
                'name' => 'Fat Loss',
                'description' => 'Kombinasi beban dan kardio untuk membakar lemak tanpa kehilangan otot.',
                'sort_order' => 3,
                'items' => [
                    ['activity' => 'Goblet Squat', 'reps' => '3 × 12'],
                    ['activity' => 'Dumbbell Press', 'reps' => '3 × 12'],
                    ['activity' => 'Rowing Machine', 'reps' => '10 menit'],
                    ['activity' => 'Treadmill Interval', 'reps' => '8 × 30 detik'],
                ],
            ],
            [
                'name' => 'Mobility',
                'description' => 'Mobilitas dan peregangan untuk menjaga sendi tetap sehat dan gerakan lebih baik.',
                'sort_order' => 4,
                'items' => [
                    ['activity' => 'Hip Flexor Stretch', 'reps' => '2 × 45 detik'],
                    ['activity' => 'Thoracic Rotation', 'reps' => '2 × 10'],
                    ['activity' => 'Shoulder Dislocate', 'reps' => '2 × 12'],
                    ['activity' => 'Cat-Cow', 'reps' => '2 × 10'],
                ],
            ],
        ];

        foreach ($programs as $data) {
            $items = $data['items'];
            unset($data['items']);

            $program = Program::updateOrCreate(
                ['name' => $data['name']],
                $data + ['is_active' => true]
            );

            // sinkronkan item: hapus yang lama lalu buat ulang
            $program->items()->delete();

            foreach ($items as $i => $item) {
                $program->items()->create($item + ['sort_order' => $i + 1]);
            }
        }
    }
}

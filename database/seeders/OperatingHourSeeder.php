<?php

namespace Database\Seeders;

use App\Models\OperatingHour;
use Illuminate\Database\Seeder;

class OperatingHourSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'label' => 'Senin – Sabtu',
                'open_time' => '07:00',
                'close_time' => '20:00',
                'days' => [0, 1, 2, 3, 4, 5],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'label' => 'Minggu',
                'open_time' => '07:00',
                'close_time' => '16:00',
                'days' => [6],
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($rows as $row) {
            OperatingHour::updateOrCreate(
                ['label' => $row['label']],
                $row
            );
        }
    }
}

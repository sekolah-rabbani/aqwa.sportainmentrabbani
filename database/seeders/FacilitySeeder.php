<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\FacilityTag;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $slides = [
            ['label' => 'Area beban', 'caption' => 'Mesin beban & free weight lengkap', 'image' => 'assets/img/space-1.webp', 'image_alt' => 'Area latihan AQWA dengan mesin beban', 'sort_order' => 1],
            ['label' => 'Ruang utama', 'caption' => 'Full AC, bersih, dan lega', 'image' => 'assets/img/space-2.webp', 'image_alt' => 'Ruang latihan AQWA', 'sort_order' => 2],
            ['label' => 'Functional', 'caption' => 'Cable & functional trainer', 'image' => 'assets/img/space-3.webp', 'image_alt' => 'Mesin cable dan functional trainer AQWA', 'sort_order' => 3],
            ['label' => 'Free weight', 'caption' => 'Rak dumbbell sampai beban berat', 'image' => 'assets/img/space-4.webp', 'image_alt' => 'Rak dumbbell AQWA', 'sort_order' => 4],
            ['label' => 'Loker', 'caption' => 'Titip barang dengan aman', 'image' => 'assets/img/gallery-2.webp', 'image_alt' => 'Loker dan ruang tunggu AQWA', 'sort_order' => 5],
            ['label' => 'Fitting room', 'caption' => 'Ganti pakaian tanpa antre', 'image' => 'assets/img/gallery-7.webp', 'image_alt' => 'Fitting room AQWA', 'sort_order' => 6],
        ];

        foreach ($slides as $slide) {
            Facility::updateOrCreate(
                ['label' => $slide['label']],
                $slide + ['is_active' => true]
            );
        }

        $tags = [
            'Personal Trainer', 'VIP Membership', 'Full AC', 'Free Parking', 'Security',
            'Water Dispenser', 'Mushola', 'Bathroom', 'Fitting Room', 'Cafetaria',
        ];

        foreach ($tags as $i => $name) {
            FacilityTag::updateOrCreate(
                ['name' => $name],
                ['name' => $name, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }
    }
}

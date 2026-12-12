<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\FacilityTag;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        // Urutan disusun seperti tur ruangan: signage & resepsionis sebagai
        // kesan pertama, lalu area alat, fasilitas penunjang, ditutup kamar mandi.
        $slides = [
            ['label' => 'Signage AQWA', 'caption' => null, 'image' => 'assets/img/facility/facility-01.webp', 'image_alt' => 'Signage logo AQWA Gym & Fitness Center menyala di dinding', 'sort_order' => 1],
            ['label' => 'Resepsionis', 'caption' => 'Meja depan siap bantu membership & jadwal', 'image' => 'assets/img/facility/facility-02.webp', 'image_alt' => 'Meja resepsionis AQWA dengan banner promo dan jadwal', 'sort_order' => 2],
            ['label' => 'Ruang utama', 'caption' => 'Full AC, cermin lebar, dan pencahayaan hangat', 'image' => 'assets/img/facility/facility-03.webp', 'image_alt' => 'Ruang latihan utama AQWA dengan mesin cable dan cermin lebar', 'sort_order' => 3],
            ['label' => 'Area beban', 'caption' => 'Mesin beban lengkap di kedua sisi ruangan', 'image' => 'assets/img/facility/facility-04.webp', 'image_alt' => 'Area beban AQWA dengan deretan mesin di kiri dan kanan', 'sort_order' => 4],
            ['label' => 'Mesin beban', 'caption' => 'Alat import dengan jalur gerak yang nyaman', 'image' => 'assets/img/facility/facility-05.webp', 'image_alt' => 'Deretan mesin beban dan rak dumbbell AQWA', 'sort_order' => 5],
            ['label' => 'Power rack', 'caption' => 'Smith machine & squat rack untuk latihan bebas', 'image' => 'assets/img/facility/facility-06.webp', 'image_alt' => 'Smith machine dan squat rack AQWA di depan cermin', 'sort_order' => 6],
            ['label' => 'Cable & functional', 'caption' => 'Cable crossover dan functional trainer', 'image' => 'assets/img/facility/facility-07.webp', 'image_alt' => 'Mesin cable crossover dan functional trainer AQWA', 'sort_order' => 7],
            ['label' => 'Bench press', 'caption' => 'Bench press station dengan rak dumbbell di sampingnya', 'image' => 'assets/img/facility/facility-08.webp', 'image_alt' => 'Bench press station dan rak dumbbell AQWA', 'sort_order' => 8],
            ['label' => 'Free weight', 'caption' => 'Dumbbell berjajar rapi dari ringan sampai berat', 'image' => 'assets/img/facility/facility-09.webp', 'image_alt' => 'Rak dumbbell AQWA berjajar dari beban ringan sampai berat', 'sort_order' => 9],
            ['label' => 'Leg area', 'caption' => 'Leg extension & leg curl untuk latihan kaki', 'image' => 'assets/img/facility/facility-10.webp', 'image_alt' => 'Mesin leg extension dan leg curl AQWA', 'sort_order' => 10],
            ['label' => 'Leg press', 'caption' => 'Leg press 45° dan treadmill', 'image' => 'assets/img/facility/facility-11.webp', 'image_alt' => 'Leg press 45 derajat dan treadmill AQWA', 'sort_order' => 11],
            ['label' => 'Ruang tunggu', 'caption' => 'Sofa santai sebelum atau sesudah latihan', 'image' => 'assets/img/facility/facility-12.webp', 'image_alt' => 'Ruang tunggu AQWA dengan sofa dan meja kayu', 'sort_order' => 12],
            ['label' => 'Loker', 'caption' => 'Loker berpintu untuk menitip barang', 'image' => 'assets/img/facility/facility-13.webp', 'image_alt' => 'Loker dan area tunggu AQWA', 'sort_order' => 13],
            ['label' => 'Ruang ganti', 'caption' => 'Bilik ganti dengan cermin besar', 'image' => 'assets/img/facility/facility-14.webp', 'image_alt' => 'Ruang ganti AQWA dengan bilik dan cermin besar', 'sort_order' => 14],
            ['label' => 'Kamar mandi', 'caption' => 'Shower dan toilet bersih, siap pakai', 'image' => 'assets/img/facility/facility-15.webp', 'image_alt' => 'Kamar mandi dan shower AQWA', 'sort_order' => 15],
        ];

        foreach ($slides as $slide) {
            Facility::updateOrCreate(
                ['label' => $slide['label']],
                $slide + ['is_active' => true]
            );
        }

        // Buang slide lama yang fotonya sudah tidak dipakai, supaya slider
        // tidak menampilkan gambar usang setelah seeder dijalankan ulang.
        Facility::query()
            ->whereNotIn('image', array_column($slides, 'image'))
            ->where(function ($query) {
                $query->where('image', 'like', 'assets/img/space-%')
                    ->orWhere('image', 'like', 'assets/img/gallery-%');
            })
            ->delete();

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

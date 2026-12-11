<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use Illuminate\Database\Seeder;

class HeroSlideSeeder extends Seeder
{
    public function run(): void
    {
        $slides = [
            [
                'title' => 'Foto utama',
                'type' => 'photo',
                'image' => 'assets/img/hero-gym.webp',
                'image_alt' => 'Area latihan AQWA Gym dengan mesin beban lengkap',
                'eyebrow' => 'AQWA GYM & FITNESS CENTER',
                'heading_line_1' => 'Gym nyaman dengan',
                'heading_line_2' => 'fasilitas lengkap',
                'blurb' => 'Latihan Maksimal, Nyaman Tanpa Batas! Nikmati fasilitas premium dengan jadwal laki & perempuan terpisah, full AC, alat import lengkap, parkir gratis, dan keamanan 24 jam.',
                'primary_label' => 'Lihat Harga',
                'primary_url' => '#harga',
                'secondary_label' => 'Chat WhatsApp',
                'secondary_url' => 'https://wa.me/6285175375475?text=Halo%20AQWA%2C%20saya%20mau%20jadwalkan%20kunjungan.',
                'link_url' => null,
                'link_aria_label' => null,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Banner Now Open',
                'type' => 'banner',
                'image' => 'assets/img/banner-now-open.webp',
                'image_alt' => 'Banner resmi AQWA Now Open: gym & fitness center, laki & perempuan dipisah',
                'eyebrow' => null,
                'heading_line_1' => null,
                'heading_line_2' => null,
                'blurb' => null,
                'primary_label' => null,
                'primary_url' => null,
                'secondary_label' => null,
                'secondary_url' => null,
                'link_url' => 'https://wa.me/6285175375475?text=Halo%20AQWA%2C%20saya%20mau%20tanya%20soal%20membership.',
                'link_aria_label' => 'Banner resmi AQWA — Now Open, laki dan perempuan dipisah',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Banner Soft Launching',
                'type' => 'banner',
                'image' => 'assets/img/banner-softlaunch.webp',
                'image_alt' => 'Banner resmi AQWA Soft Launching: here we go, you are the first of squad',
                'eyebrow' => null,
                'heading_line_1' => null,
                'heading_line_2' => null,
                'blurb' => null,
                'primary_label' => null,
                'primary_url' => null,
                'secondary_label' => null,
                'secondary_url' => null,
                'link_url' => 'https://wa.me/6285175375475?text=Halo%20AQWA%2C%20saya%20mau%20ikut%20soft%20launching.',
                'link_aria_label' => 'Banner resmi AQWA — Soft Launching',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($slides as $slide) {
            HeroSlide::updateOrCreate(
                ['title' => $slide['title']],
                $slide
            );
        }
    }
}

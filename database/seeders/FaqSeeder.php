<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'Lokasinya di mana?',
                'answer' => 'Jl. AH. Nasution No. 285, Pasanggrahan, Kec. Ujung Berung, Kota Bandung, Jawa Barat 40614. <a href="https://www.google.com/maps/search/?api=1&amp;query=Jl.+AH.+Nasution+No.285,+Pasanggrahan,+Ujung+Berung,+Bandung" target="_blank" rel="noopener">Buka di Google Maps</a>.',
            ],
            [
                'question' => 'Jam bukanya kapan?',
                'answer' => 'Senin–Sabtu <strong>07.00–20.00</strong>, Minggu <strong>07.00–16.00</strong>. Datang pagi sebelum kerja atau malam setelah pulang kerja sama-sama bisa.',
            ],
            [
                'question' => 'Benar laki & perempuan dipisah?',
                'answer' => 'Benar. Jadwal dibagi bergantian: <strong>Laki-laki di tanggal ganjil</strong> dan <strong>Perempuan di tanggal genap</strong>, supaya latihan tetap nyaman dan sesuai syariat.',
            ],
            [
                'question' => 'Saya pemula, bisa ikut?',
                'answer' => 'Bisa. Akses Coach Langsung membantu dari gerakan dasar, cara pakai alat, sampai menyusun program sesuai tujuanmu.',
            ],
            [
                'question' => 'Apakah harus bayar personal trainer terpisah?',
                'answer' => 'Pendampingan dasar dengan akses coach langsung sudah termasuk dalam membership. Untuk sesi personal training intensif, tanya langsung ke admin lewat WhatsApp.',
            ],
            [
                'question' => 'Ada parkir dan fasilitas lain?',
                'answer' => 'Ada. Parkir gratis, security, full AC, water dispenser, mushola, bathroom, fitting room, dan cafetaria.',
            ],
            [
                'question' => 'Bagaimana cara daftar?',
                'answer' => 'Chat admin lewat <a href="https://wa.me/6285175375475?text=Halo%20AQWA%2C%20saya%20mau%20daftar%20membership." target="_blank" rel="noopener">WhatsApp 0851-7537-5475</a>, atau datang langsung ke lokasi. Bisa lihat-lihat tempatnya dulu sebelum memutuskan.',
            ],
        ];

        foreach ($faqs as $i => $faq) {
            Faq::updateOrCreate(
                ['question' => $faq['question']],
                $faq + ['is_active' => true, 'sort_order' => $i + 1]
            );
        }
    }
}

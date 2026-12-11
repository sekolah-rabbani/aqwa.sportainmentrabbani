<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* ---------------------------------------------------------
         | Hero slides (foto utama + banner)
         | --------------------------------------------------------- */
        Schema::create('aq_mst_hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();          // judul internal (untuk admin)
            $table->enum('type', ['photo', 'banner'])->default('photo');

            $table->string('image');                      // path relatif, mis. assets/img/hero-gym.webp
            $table->string('image_alt')->nullable();

            // konten teks (dipakai kalau type = photo)
            $table->string('eyebrow')->nullable();
            $table->string('heading_line_1')->nullable();
            $table->string('heading_line_2')->nullable();
            $table->text('blurb')->nullable();

            // tombol
            $table->string('primary_label')->nullable();
            $table->string('primary_url')->nullable();
            $table->string('secondary_label')->nullable();
            $table->string('secondary_url')->nullable();

            // untuk type = banner: seluruh slide jadi link
            $table->string('link_url')->nullable();
            $table->string('link_aria_label')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        /* ---------------------------------------------------------
         | Jam operasional (per baris / per hari)
         | --------------------------------------------------------- */
        Schema::create('aq_mst_operating_hours', function (Blueprint $table) {
            $table->id();
            $table->string('label');                      // "Senin – Sabtu", "Minggu"
            $table->string('open_time', 5)->default('07:00');
            $table->string('close_time', 5)->default('20:00');
            $table->json('days')->nullable();             // [1,2,3,4,5,6] (0=Minggu) untuk status buka/tutup
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        /* ---------------------------------------------------------
         | Fasilitas (slider foto)
         | --------------------------------------------------------- */
        Schema::create('aq_mst_facilities', function (Blueprint $table) {
            $table->id();
            $table->string('label');                      // tag, mis. "Area beban"
            $table->string('caption')->nullable();        // teks, mis. "Mesin beban & free weight lengkap"
            $table->string('image');                      // path relatif
            $table->string('image_alt')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        /* ---------------------------------------------------------
         | Chip fasilitas (daftar singkat di bawah slider)
         | --------------------------------------------------------- */
        Schema::create('aq_mst_facility_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        /* ---------------------------------------------------------
         | Program latihan
         | --------------------------------------------------------- */
        Schema::create('aq_mst_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // Strength, Hypertrophy, ...
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        /* ---------------------------------------------------------
         | Item program (aktivitas + repetisi)
         | --------------------------------------------------------- */
        Schema::create('aq_mst_program_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('aq_mst_programs')->cascadeOnDelete();
            $table->string('activity');                   // "Paused Bench Press"
            $table->string('reps')->nullable();           // "3 × 5", "3 × 30 detik"
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['program_id', 'sort_order']);
        });

        /* ---------------------------------------------------------
         | FAQ
         | --------------------------------------------------------- */
        Schema::create('aq_mst_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');                       // boleh berisi HTML sederhana
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_mst_faqs');
        Schema::dropIfExists('aq_mst_program_items');
        Schema::dropIfExists('aq_mst_programs');
        Schema::dropIfExists('aq_mst_facility_tags');
        Schema::dropIfExists('aq_mst_facilities');
        Schema::dropIfExists('aq_mst_operating_hours');
        Schema::dropIfExists('aq_mst_hero_slides');
    }
};

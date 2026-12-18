<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Konten halaman proyek / area (/kategori/{slug}).
     * Semua kolom opsional: bagian yang kosong tidak ditampilkan di halaman.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('tagline')->nullable()->after('wa_message_template')
                ->comment('Kalimat pendek di bawah judul halaman');
            $table->string('developer')->nullable()->after('tagline');
            $table->text('description')->nullable()->after('developer')
                ->comment('Deskripsi proyek/area, paragraf dipisah baris kosong');
            $table->json('access_points')->nullable()->after('description')
                ->comment('[{place, time}] — lokasi terdekat & waktu tempuh');
            $table->json('facilities')->nullable()->after('access_points')
                ->comment('[string] — daftar fasilitas');
            $table->json('faqs')->nullable()->after('facilities')
                ->comment('[{question, answer}]');
            $table->string('map_query')->nullable()->after('faqs')
                ->comment('Kata kunci lokasi untuk peta Google Maps');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn([
                'tagline', 'developer', 'description',
                'access_points', 'facilities', 'faqs', 'map_query',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pencatatan turun harga: diisi saat admin menurunkan harga dan mencentang
     * "Tampilkan sebagai Turun Harga". Lihat Property::applyPriceChange().
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('previous_price', 20, 2)->nullable()->after('price')
                ->comment('Harga sebelum turun');
            $table->timestamp('price_dropped_at')->nullable()->after('previous_price')
                ->comment('Waktu harga terakhir diturunkan');
            $table->index('price_dropped_at');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['price_dropped_at']);
            $table->dropColumn(['previous_price', 'price_dropped_at']);
        });
    }
};

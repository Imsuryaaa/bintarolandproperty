<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            // JSON array of theme slugs this property belongs to.
            // Example: ["dekat-stasiun", "ready-stock"]
            // Admin can tick multiple themes from the form.
            $table->json('catalog_themes')->nullable()->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('catalog_themes');
        });
    }
};

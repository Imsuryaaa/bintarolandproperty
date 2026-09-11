<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds SEO metadata and WhatsApp template fields to the categories table.
     * These fields power the Thematic Catalog landing pages for Google Ads.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // SEO fields for Google Ads Quality Score
            $table->string('meta_title')->nullable()->after('group_type')
                ->comment('Custom <title> tag for this category landing page');
            $table->text('meta_description')->nullable()->after('meta_title')
                ->comment('Custom <meta description> for this category landing page');

            // Banner copywriting fields (shown above listing grid)
            $table->string('banner_headline')->nullable()->after('meta_description')
                ->comment('Short attention-grabbing headline e.g. "Unit Terbatas! Cicilan mulai 5 Jt/bln"');
            $table->string('banner_subtext')->nullable()->after('banner_headline')
                ->comment('Supporting text below banner headline');
            $table->string('banner_badge')->nullable()->after('banner_subtext')
                ->comment('Urgent badge text e.g. "Promo Terbatas" or "Stok Menipis"');

            // WhatsApp conversion fields
            $table->text('wa_message_template')->nullable()->after('banner_badge')
                ->comment('Pre-filled WhatsApp message. Use {category_name} as placeholder.');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn([
                'meta_title',
                'meta_description',
                'banner_headline',
                'banner_subtext',
                'banner_badge',
                'wa_message_template',
            ]);
        });
    }
};

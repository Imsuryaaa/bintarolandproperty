<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    /**
     * Display a thematic catalog landing page.
     * URL: /katalog/{tema} — static, SSR, Google Ads Final URL.
     *
     * Properti yang tampil = properti yang di-tag admin dengan tema ini
     * via field catalog_themes (JSON array) di tabel properties.
     */
    public function show(Request $request, string $tema): View
    {
        $themes = Property::CATALOG_THEMES;

        if (! isset($themes[$tema])) {
            abort(404);
        }

        $themeConfig = $this->getThemeConfig($tema);

        // Query: hanya properti yang catalog_themes-nya mengandung $tema
        $query = Property::query()
            ->with(['categories', 'photos', 'conditions'])
            ->whereRaw('JSON_CONTAINS(catalog_themes, ?)', ['"' . $tema . '"']);

        // Sort
        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'price_low'  => $query->orderBy('price', 'asc'),
            'price_high' => $query->orderBy('price', 'desc'),
            default      => $query->latest(),
        };

        $properties = $query->paginate(12)->withQueryString();

        // WhatsApp
        $phone     = env('WHATSAPP_NUMBER', '6281234567890');
        $waMessage = $themeConfig['wa_message'];
        $waUrl     = 'https://wa.me/' . $phone . '?text=' . urlencode($waMessage);

        $theme = $themeConfig;

        return view('katalog.thematic', compact(
            'theme',
            'tema',
            'properties',
            'sort',
            'waUrl',
            'waMessage'
        ));
    }

    /**
     * Copywriting & SEO config per tema.
     */
    private function getThemeConfig(string $tema): array
    {
        $configs = [
            'dekat-stasiun' => [
                'title'            => 'Dekat Stasiun KRL',
                'meta_title'       => 'Rumah Dijual Dekat Stasiun Bintaro – KRL Commuter Line | Bintaro Land Property',
                'meta_description' => 'Cari rumah dekat stasiun KRL di Bintaro? Temukan pilihan properti strategis dekat Stasiun Sudimara, Jurangmangu & Rawabuntu. Harga terbaik, proses cepat.',
                'banner_headline'  => '🚉 Rumah Strategis, 5 Menit ke Stasiun KRL',
                'banner_subtext'   => 'Nikmati kemudahan commuting ke Jakarta tanpa macet. Unit ready-stock tersedia sekarang.',
                'banner_badge'     => 'Lokasi Premium',
                'wa_message'       => 'Halo Bintaro Land Property 👋 Saya tertarik dengan properti *dekat stasiun KRL* di area Bintaro. Apakah masih ada unit yang tersedia? Terima kasih.',
            ],
            'budget-2-miliar' => [
                'title'            => 'Budget di Bawah 2 Miliar',
                'meta_title'       => 'Rumah Dijual Bintaro Harga di Bawah 2 Miliar | Bintaro Land Property',
                'meta_description' => 'Temukan rumah impian di Bintaro dengan budget di bawah Rp 2 Miliar. Pilihan terlengkap dari kluster primary maupun secondary. Konsultasi gratis!',
                'banner_headline'  => '💰 Hunian Nyaman, Budget di Bawah 2 Miliar!',
                'banner_subtext'   => 'Cicilan mulai 7 juta/bulan dengan KPR bunga kompetitif.',
                'banner_badge'     => 'Terjangkau',
                'wa_message'       => 'Halo Bintaro Land Property 👋 Saya mencari rumah di Bintaro dengan *budget di bawah 2 Miliar*. Bisa dibantu info stok & simulasi KPR-nya? Terima kasih.',
            ],
            'ready-stock' => [
                'title'            => 'Ready Stock & Siap Huni',
                'meta_title'       => 'Rumah Ready Stock Siap Huni di Bintaro Jaya | Bintaro Land Property',
                'meta_description' => 'Tidak mau nunggu lama? Temukan rumah ready stock siap huni di kawasan Bintaro Jaya. Bisa langsung KPR dan ditempati bulan ini.',
                'banner_headline'  => '🏠 Ready Stock! Langsung Huni Bulan Ini',
                'banner_subtext'   => 'Unit siap huni tanpa inden. Proses KPR cepat 14 hari, free biaya notaris.',
                'banner_badge'     => 'Siap Huni',
                'wa_message'       => 'Halo Bintaro Land Property 👋 Saya tertarik dengan unit *ready stock siap huni* di Bintaro. Mohon info stok, harga, dan proses KPR-nya. Terima kasih.',
            ],
            'investasi-properti' => [
                'title'            => 'Investasi Properti Bintaro',
                'meta_title'       => 'Investasi Properti Terbaik di Bintaro Jaya – ROI Tinggi | Bintaro Land Property',
                'meta_description' => 'Bintaro Jaya adalah kawasan dengan pertumbuhan harga properti konsisten. Temukan pilihan investasi rumah, ruko, dan kavling terbaik.',
                'banner_headline'  => '📈 Investasi Properti Bintaro – Nilai Naik Terus!',
                'banner_subtext'   => 'Kawasan terencana dengan ROI rata-rata 8-12% per tahun.',
                'banner_badge'     => 'High ROI',
                'wa_message'       => 'Halo Bintaro Land Property 👋 Saya tertarik untuk *investasi properti* di Bintaro Jaya. Bisa info pilihan terbaik dari sisi ROI? Terima kasih.',
            ],
            'hotsale-terbatas' => [
                'title'            => 'Penawaran Terbatas – Hotsale',
                'meta_title'       => 'Properti Hotsale Pilihan di Bintaro – Penawaran Terbatas! | Bintaro Land Property',
                'meta_description' => 'Unit hotsale dengan penawaran eksklusif di kawasan Bintaro Jaya. Harga spesial, bonus menarik, dan unit terbatas. Hubungi kami sekarang!',
                'banner_headline'  => '🔥 Penawaran Hotsale – Stok Sangat Terbatas!',
                'banner_subtext'   => 'Unit pilihan dengan bonus furnishing + free biaya KPR. Penawaran berakhir akhir bulan ini.',
                'banner_badge'     => '⚡ Terbatas',
                'wa_message'       => 'Halo Bintaro Land Property 👋 Saya tertarik dengan *unit hotsale* yang tersedia. Bisa info detail harga dan bonus yang masih berlaku? Terima kasih.',
            ],
        ];

        return $configs[$tema] ?? [];
    }

    /**
     * Expose theme slugs for sitemap & homepage.
     */
    public static function getThemes(): array
    {
        return Property::CATALOG_THEMES;
    }
}

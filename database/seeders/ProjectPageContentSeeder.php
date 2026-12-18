<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Konten halaman proyek & area (/kategori/{slug}) — riset Desember 2026.
 *
 * Jalankan: php artisan db:seed --class=ProjectPageContentSeeder
 * Aman dijalankan ulang (menimpa kolom konten halaman, tidak menyentuh listing).
 *
 * Sumber utama:
 * - Tipe unit: halaman resmi bintarojaya.id/developments (Desember 2026)
 * - Kelurahan/kecamatan, distrik, transportasi, fasilitas kawasan: Wikipedia "Bintaro Jaya" (EN & ID)
 * - Konsep & lokasi cluster yang tidak ada di sumber resmi: media properti (Kontan, Industry.co.id,
 *   detikFinance) dan materi pemasaran; ditulis seperlunya saja.
 *
 * Sengaja TIDAK ditulis: harga (sudah dihitung otomatis dari listing), alamat rumah,
 * dan waktu tempuh dalam menit (angka di materi pemasaran saling bertentangan).
 */
class ProjectPageContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $slug => $page) {
            $category = Category::where('slug', $slug)->first();

            if (! $category) {
                $this->command?->warn("Lewati: kategori '{$slug}' tidak ditemukan.");
                continue;
            }

            foreach (['meta_title' => 60, 'meta_description' => 160] as $field => $max) {
                if (mb_strlen($page[$field]) > $max) {
                    $this->command?->warn("{$slug}: {$field} " . mb_strlen($page[$field]) . " karakter (disarankan ≤ {$max}).");
                }
            }

            $category->update([
                'meta_title'       => $page['meta_title'],
                'meta_description' => $page['meta_description'],
                'tagline'          => $page['tagline'],
                'developer'        => $page['developer'] ?? null,
                'description'      => trim($page['description']),
                'access_points'    => $page['access'],
                'facilities'       => $page['facilities'],
                'faqs'             => $page['faqs'],
                'map_query'        => $page['map'],
            ]);
        }
    }

    /* ─── Potongan bersama ─────────────────────────────────────── */

    private const JRP = 'PT Jaya Real Property Tbk';

    private function access(string ...$keys): array
    {
        $all = [
            'tol_parigi'  => ['place' => 'Gerbang tol Parigi', 'time' => 'Tol Kunciran–Serpong'],
            'tol_aren'    => ['place' => 'Gerbang tol Pondok Aren', 'time' => 'Tol Ulujami–Serpong'],
            'jorr'        => ['place' => 'Tol Lingkar Luar Jakarta 2 (JORR 2)', 'time' => 'Jalan tol'],
            'krl_jm'      => ['place' => 'Stasiun KRL Jurangmangu', 'time' => 'Commuter Line'],
            'krl_pr'      => ['place' => 'Stasiun KRL Pondok Ranji', 'time' => 'Commuter Line'],
            'krl_sd'      => ['place' => 'Stasiun KRL Sudimara', 'time' => 'Commuter Line'],
            'intrans_ed'  => ['place' => 'In-Trans Bintaro Jaya: Stasiun Jurangmangu – Distrik Emerald/Discovery', 'time' => 'Shuttle'],
            'intrans_keb' => ['place' => 'In-Trans Bintaro Jaya: Stasiun Jurangmangu – Distrik Kebayoran', 'time' => 'Shuttle'],
            'intrans_cbd' => ['place' => 'In-Trans Bintaro Jaya: Stasiun Jurangmangu – CBD Bintaro', 'time' => 'Shuttle'],
            'intrans_gr'  => ['place' => 'In-Trans Bintaro Jaya: Stasiun Jurangmangu – Pasar Modern Graha Raya', 'time' => 'Shuttle'],
            'royaltrans'  => ['place' => 'Royaltrans ke Stasiun MRT Fatmawati', 'time' => 'Bus premium'],
            'damri'       => ['place' => 'Bus DAMRI ke Bandara Soekarno-Hatta', 'time' => 'Bus bandara'],
            'tj8e'        => ['place' => 'Transjakarta 8E Bintaro Jaya (Sektor 1) – Blok M', 'time' => 'Bus'],
        ];

        return array_map(fn ($k) => $all[$k], $keys);
    }

    private function facilities(string ...$keys): array
    {
        $all = [
            'bxc'        => 'Mal Bintaro Jaya Xchange di CBD Bintaro Jaya',
            'rspi'       => 'RS Pondok Indah – Bintaro Jaya',
            'premier'    => 'RS Premier Bintaro',
            'upj'        => 'Universitas Pembangunan Jaya',
            'stan'       => 'Kampus PKN STAN',
            'sekolah9'   => 'British School Jakarta dan Jakarta Japanese School (Sektor 9)',
            'freshmkt'   => 'Fresh Market Emerald Bintaro',
            'menteng'    => 'Taman Menteng Bintaro (taman kawasan seluas sekitar 30 ha)',
            'bxsea'      => 'BXSea, akuarium di Bintaro Jaya Xchange',
            'plaza'      => 'Bintaro Plaza',
            'pasargr'    => 'Pasar Modern Graha Raya',
        ];

        return array_map(fn ($k) => $all[$k], $keys);
    }

    private function faqKpr(string $name): array
    {
        return [
            'question' => "Apakah properti di {$name} bisa dibeli dengan KPR?",
            'answer'   => "Bisa, baik unit baru dari developer maupun unit second. Kami bantu cek ketersediaan unit dan menghitung kisaran cicilannya. Anda juga bisa menghitung sendiri di halaman Simulasi KPR.",
        ];
    }

    private function faqDeveloper(string $name): array
    {
        return [
            'question' => "Siapa pengembang {$name}?",
            'answer'   => "{$name} dikembangkan oleh " . self::JRP . ", pengembang kota mandiri Bintaro Jaya yang dibangun sejak 1979.",
        ];
    }

    private function faq(string $question, string $answer): array
    {
        return ['question' => $question, 'answer' => $answer];
    }

    /* ─── Konten per halaman ───────────────────────────────────── */

    private function pages(): array
    {
        return array_merge($this->primaryPages(), $this->secondaryPages(), $this->outsidePages());
    }

    private function primaryPages(): array
    {
        return [

            // ── Distrik Discovery (Parigi Lama, Pondok Aren) ─────────────
            'aira-discovery-riviera' => [
                'meta_title'       => 'Rumah Aira Discovery Riviera Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Rumah dua lantai di Aira, Discovery Riviera, Bintaro Jaya: tipe 5x11 sampai 7x12, 2–4 kamar. Lihat unit tersedia dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Cluster pertama di Discovery Riviera, dengan rumah dua lantai mulai lebar 5 meter.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Aira adalah cluster pertama di Discovery Riviera, bagian dari distrik Discovery Residences di Bintaro Jaya. Secara administratif kawasan Discovery berada di Kelurahan Parigi Lama, Kecamatan Pondok Aren, Tangerang Selatan. Discovery Riviera sendiri dirancang terdiri dari beberapa cluster; Aira dibuka lebih dulu, disusul Bria.

Pilihan tipenya paling beragam di Discovery Riviera, semuanya rumah dua lantai: dari tipe 5x11 (luas tanah 55 m², bangunan 55 m², 2 kamar tidur) sampai 7x12 (luas tanah 84 m², bangunan 94 m², 3+1 kamar tidur). Ukuran ini membuat Aira menjadi salah satu pintu masuk paling terjangkau untuk rumah baru di distrik Discovery, cocok untuk pasangan muda atau keluarga kecil.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Tipe apa saja yang tersedia di Aira?', 'Menurut data resmi Bintaro Jaya: 5x11, 5x12, 6x12, 7x11, dan 7x12, ditambah varian Aira X dan Aira Y. Semua dua lantai, dengan 2 sampai 3+1 kamar tidur dan luas bangunan 55–94 m².'),
                    $this->faq('Apakah Discovery Riviera punya club house?', 'Materi pemasaran Discovery Riviera menyebut club house dengan kolam renang dan jogging track. Tanyakan status pembangunannya ke kami sebelum survey.'),
                    $this->faqKpr('Aira'),
                ],
                'map' => 'Discovery Riviera Bintaro Jaya, Pondok Aren',
            ],

            'bria-discovery-riviera' => [
                'meta_title'       => 'Rumah Bria Discovery Riviera Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Bria, cluster kedua Discovery Riviera di Bintaro Jaya: rumah dua lantai tipe Bria 6 dan Bria 7, 3 sampai 3+1 kamar. Tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Cluster kedua Discovery Riviera, dengan dua tipe rumah dua lantai yang lebih lega.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Bria adalah cluster kedua di Discovery Riviera setelah Aira, masih di distrik Discovery Residences, Kelurahan Parigi Lama, Pondok Aren, Tangerang Selatan.

Bria hanya punya dua tipe, keduanya rumah dua lantai dengan carport untuk dua mobil: Bria 6 (luas tanah 72 m², bangunan 87 m², 3 kamar tidur) dan Bria 7 (luas tanah 84 m², bangunan 107 m², 3+1 kamar tidur). Dibanding Aira dengan luas tanah yang sama, bangunan Bria sedikit lebih besar, sehingga cocok untuk keluarga yang butuh ruang lebih tanpa naik ke kavling yang jauh lebih lebar.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apa beda Bria dan Aira?', 'Keduanya di Discovery Riviera. Aira punya lebih banyak tipe mulai lebar 5 meter, sedangkan Bria hanya lebar 6 dan 7 meter dengan bangunan lebih besar: 87 m² untuk Bria 6 dan 107 m² untuk Bria 7.'),
                    $this->faqDeveloper('Bria'),
                    $this->faqKpr('Bria'),
                ],
                'map' => 'Discovery Riviera Bintaro Jaya, Pondok Aren',
            ],

            'discovery-altezza' => [
                'meta_title'       => 'Rumah Discovery Altezza Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Discovery Altezza di Bintaro Jaya: rumah tipe Aveza, Cadenza, dan Forenza, luas tanah 75–100 m². Lihat unit tersedia dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Cluster di distrik Discovery dengan tiga tipe rumah, luas tanah 75 sampai 100 m².',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Discovery Altezza adalah cluster di distrik Discovery Residences, Bintaro Jaya, yang secara administratif berada di Kelurahan Parigi Lama, Pondok Aren, Tangerang Selatan.

Tipe rumahnya diberi nama sendiri: Aveza (luas tanah 100 m², bangunan 115 m², 3+1 kamar tidur), Cadenza (88 m² / 106 m², 3+1 kamar tidur), dan Forenza (75 m²) yang tersedia dalam versi dua lantai 3 kamar atau satu lantai 2 kamar. Rentang ukurannya menengah: lebih besar dari rumah kompak di Discovery Riviera, tetapi belum sebesar cluster premium seperti Azzura.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Tipe apa saja di Discovery Altezza?', 'Aveza (LT 100 m², LB 115 m²), Cadenza (LT 88 m², LB 106 m²), dan Forenza (LT 75 m²) dalam versi dua lantai atau satu lantai.'),
                    $this->faqDeveloper('Discovery Altezza'),
                    $this->faqKpr('Discovery Altezza'),
                ],
                'map' => 'Discovery Altezza Bintaro Jaya, Pondok Aren',
            ],

            'discovery-azzura' => [
                'meta_title'       => 'Rumah Discovery Azzura Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Discovery Azzura, cluster premium di distrik Discovery Bintaro Jaya: rumah dua lantai luas tanah 136–170 m², 3+1 sampai 4+1 kamar. Tanya stok ke kami.',
                'tagline'          => 'Cluster premium di distrik Discovery dengan rumah dua lantai berkavling lebar.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Discovery Azzura adalah salah satu cluster di distrik Discovery Residences, Bintaro Jaya, Kelurahan Parigi Lama, Pondok Aren, Tangerang Selatan. Media properti menyebutnya sebagai cluster premium di distrik ini.

Semua tipenya rumah dua lantai dengan kavling lebar: Azzura 8 (luas tanah 136 m², bangunan 190 m², 4+1 kamar tidur), Azzura 10 (170 m² / 238 m², 4+1 kamar tidur, carport tiga mobil), dan Azzura Lite (136 m² / 161 m², 3+1 kamar tidur) untuk yang ingin tanah lebar dengan bangunan lebih ringkas.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'royaltrans'),
                'facilities' => array_merge(['Taman dan taman bermain di dalam cluster', 'Keamanan cluster'], $this->facilities('freshmkt', 'bxc')),
                'faqs'       => [
                    $this->faq('Berapa luas tanah rumah di Discovery Azzura?', 'Tipe Azzura 8 dan Azzura Lite di luas tanah 136 m², tipe Azzura 10 di 170 m². Semua dua lantai.'),
                    $this->faqDeveloper('Discovery Azzura'),
                    $this->faqKpr('Discovery Azzura'),
                ],
                'map' => 'Discovery Azzura Bintaro Jaya, Pondok Aren',
            ],

            'maika-discovery-aluvia' => [
                'meta_title'       => 'Rumah Maika Discovery Aluvia Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Maika di Discovery Aluvia, Bintaro Jaya: rumah tiga lantai dengan attic, tipe Maika 6 dan Maika 7, 4+1 sampai 5+1 kamar. Tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah tiga lantai dengan ruang attic di cluster Discovery Aluvia.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Maika adalah tipe rumah di cluster Discovery Aluvia, distrik Discovery Residences, Bintaro Jaya (Parigi Lama, Pondok Aren, Tangerang Selatan).

Ciri khasnya tiga lantai dengan ruang attic di lantai teratas, sehingga jumlah kamarnya banyak untuk luas tanah yang tidak terlalu besar: Maika 6 (luas tanah 90 m², bangunan 110 m², 4+1 kamar tidur) dan Maika 7 (105 m² / 139 m², 5+1 kamar tidur), keduanya dengan carport dua mobil. Cocok untuk keluarga besar atau yang butuh ruang kerja terpisah.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apa itu ruang attic di rumah Maika?', 'Lantai ketiga di bawah atap yang bisa dipakai sebagai kamar tambahan, ruang kerja, atau penyimpanan. Itu sebabnya Maika punya 4+1 sampai 5+1 kamar tidur di luas tanah 90–105 m².'),
                    $this->faq('Apa beda Maika dan Vista di Discovery Aluvia?', 'Maika tiga lantai dengan attic, sedangkan Vista dua lantai dengan pilihan lebar 6, 7, dan 8 meter.'),
                    $this->faqKpr('Maika'),
                ],
                'map' => 'Discovery Aluvia Bintaro Jaya, Pondok Aren',
            ],

            'vista-discovery-aluvia' => [
                'meta_title'       => 'Rumah Vista Discovery Aluvia Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Vista di Discovery Aluvia, Bintaro Jaya: rumah dua lantai lebar 6, 7, dan 8 meter, 3 sampai 4 kamar. Lihat unit dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah dua lantai di Discovery Aluvia dengan pilihan lebar 6, 7, dan 8 meter.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Vista adalah tipe rumah dua lantai di cluster Discovery Aluvia, distrik Discovery Residences, Bintaro Jaya (Parigi Lama, Pondok Aren, Tangerang Selatan).

Pilihannya berdasarkan lebar kavling: Vista 6 (bangunan 125 m², 4 kamar tidur), Vista 6SE (luas tanah 72 m², bangunan 91 m², 3 kamar tidur), Vista 7 (bangunan 146 m², 4 kamar tidur), dan Vista 8 (bangunan 167 m², 4 kamar tidur, carport tiga mobil). Berbeda dengan Maika yang tiga lantai, Vista tetap dua lantai sehingga lebih nyaman untuk penghuni yang tidak ingin banyak naik tangga.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Berapa jumlah kamar rumah Vista?', 'Vista 6SE punya 3 kamar tidur, sedangkan Vista 6, 7, dan 8 punya 4 kamar tidur. Luas bangunannya 91–167 m².'),
                    $this->faqDeveloper('Vista di Discovery Aluvia'),
                    $this->faqKpr('Vista'),
                ],
                'map' => 'Discovery Aluvia Bintaro Jaya, Pondok Aren',
            ],

            'montana' => [
                'meta_title'       => 'Rumah Montana Discovery Flamine Bintaro | Bintaro Land',
                'meta_description' => 'Montana di Discovery Flamine, Bintaro Jaya: rumah bergaya American Classic, tanah 135 m², dua lantai atau tiga lantai dengan attic. Tanya stok ke kami.',
                'tagline'          => 'Rumah bergaya American Classic di Discovery Flamine, tersedia versi dengan attic.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Montana adalah tipe rumah di cluster Discovery Flamine, distrik Discovery Residences, Bintaro Jaya (Parigi Lama, Pondok Aren, Tangerang Selatan). Materi pemasarannya menonjolkan desain fasad American Classic.

Ada dua versi di luas tanah 135 m²: Montana Standar (bangunan 144 m², dua lantai, 4+1 kamar tidur) dan Montana Attic (bangunan 168 m², tiga lantai dengan attic, 5+1 kamar tidur). Keduanya dengan carport dua mobil.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apa beda Montana Standar dan Montana Attic?', 'Luas tanahnya sama, 135 m². Montana Standar dua lantai dengan 4+1 kamar tidur, sedangkan Montana Attic tiga lantai dengan 5+1 kamar tidur dan luas bangunan 168 m².'),
                    $this->faqDeveloper('Montana'),
                    $this->faqKpr('Montana'),
                ],
                'map' => 'Discovery Flamine Bintaro Jaya, Pondok Aren',
            ],

            // ── Distrik Botanica ─────────────────────────────────────
            'botanica-arallia' => [
                'meta_title'       => 'Rumah Botanica Aralia Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Botanica Aralia, cluster pertama distrik Botanica di Bintaro Jaya: rumah dua lantai luas tanah 112–144 m², 4+1 sampai 5+1 kamar. Tanya stok ke kami.',
                'tagline'          => 'Cluster pertama di distrik Botanica Bintaro Jaya, dengan rumah dua lantai berkavling lega.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Botanica Aralia (sering juga ditulis "Arallia") adalah cluster pertama di distrik Botanica, Bintaro Jaya, di wilayah Parigi, Pondok Aren, Tangerang Selatan. Saat diluncurkan, Botanica Aralia diperkenalkan sebagai cluster pertama dari empat cluster yang direncanakan di distrik ini, dengan tema "Tree".

Semua tipenya rumah dua lantai dengan carport dua mobil: Aralia 7 (luas tanah 112 m², bangunan 138 m², 4+1 kamar tidur), Aralia 8 (128 m² / 156 m², 4+1 kamar tidur), dan Aralia 9 (144 m² / 179 m², 5+1 kamar tidur). Distrik Botanica berada dekat akses Gerbang Tol Parigi.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'krl_jm', 'damri'),
                'facilities' => array_merge(['Keamanan 24 jam dan CCTV', 'Taman di dalam cluster'], $this->facilities('bxc', 'rspi')),
                'faqs'       => [
                    $this->faq('Apa beda Botanica Aralia dan Botanica Bellisa?', 'Keduanya di distrik Botanica dan sama-sama rumah dua lantai. Aralia mulai luas tanah 112 m² sampai 144 m², sedangkan Bellisa mulai 96 m² sampai 128 m².'),
                    $this->faqDeveloper('Botanica Aralia'),
                    $this->faqKpr('Botanica Aralia'),
                ],
                'map' => 'Botanica Aralia Bintaro Jaya, Pondok Aren',
            ],

            'botanica-bellisa' => [
                'meta_title'       => 'Rumah Botanica Bellisa Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Botanica Bellisa di Bintaro Jaya: rumah dua lantai tipe Bellisa 6, 7, dan 8, luas tanah 96–128 m², 4 sampai 4+1 kamar. Lihat unit dan tanya stok ke kami.',
                'tagline'          => 'Cluster di distrik Botanica dengan tiga tipe rumah dua lantai, dekat akses Tol Parigi.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Botanica Bellisa adalah cluster di distrik Botanica, Bintaro Jaya, wilayah Parigi, Pondok Aren, Tangerang Selatan, satu distrik dengan Botanica Aralia.

Tersedia tiga tipe rumah dua lantai dengan carport dua mobil: Bellisa 6 (luas tanah 96 m², bangunan 121 m², 4 kamar tidur), Bellisa 7 (112 m² / 149 m², 4+1 kamar tidur), dan Bellisa 8 (128 m² / 173 m², 4+1 kamar tidur). Setiap naik satu tipe, luas tanah bertambah 16 m². Bellisa menjadi pilihan masuk ke distrik Botanica dengan luas tanah lebih kecil dibanding Aralia.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'krl_jm', 'damri'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Tipe apa saja di Botanica Bellisa?', 'Bellisa 6 (LT 96 m², LB 121 m², 4 kamar), Bellisa 7 (LT 112 m², LB 149 m², 4+1 kamar), dan Bellisa 8 (LT 128 m², LB 173 m², 4+1 kamar). Semua dua lantai.'),
                    $this->faqDeveloper('Botanica Bellisa'),
                    $this->faqKpr('Botanica Bellisa'),
                ],
                'map' => 'Botanica Bellisa Bintaro Jaya, Pondok Aren',
            ],

            // ── Distrik Kebayoran & CBD Sektor 7 ───────────────────────
            'chiara-kebayoran-village' => [
                'meta_title'       => 'Rumah Chiara Kebayoran Village Bintaro | Bintaro Land',
                'meta_description' => 'Chiara di Kebayoran Village, Bintaro Jaya Sektor 7: rumah dua lantai berkavling lebar, luas tanah sekitar 170–200 m². Lihat unit dan tanya stok ke kami.',
                'tagline'          => 'Rumah dua lantai berkavling lebar di Kebayoran Village, Sektor 7 Bintaro Jaya.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Chiara adalah tipe rumah di dalam Kebayoran Village, distrik Kebayoran di Bintaro Jaya. Kebayoran Village berada di Sektor 7, di seberang kampus Universitas Pembangunan Jaya, dan secara administratif masuk Kelurahan Pondok Pucung, Pondok Aren, Tangerang Selatan.

Chiara dipasarkan sebagai rumah dua lantai dengan luas tanah sekitar 170 m² dan 200 m². Ukuran kavling ini termasuk lega untuk distrik Kebayoran, cocok bagi keluarga yang butuh halaman dan ruang lebih tanpa pindah ke rumah tiga lantai. Detail tipe dan ketersediaan unit sebaiknya dicek langsung, karena data yang beredar di materi pemasaran berbeda-beda.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_keb', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('upj', 'bxc', 'premier', 'rspi'),
                'faqs'       => [
                    $this->faq('Apakah Chiara cluster tersendiri?', 'Sumber yang beredar berbeda pendapat. Chiara dipasarkan sebagai tipe rumah baru di dalam kawasan Kebayoran Village yang sudah ada, di Sektor 7 Bintaro Jaya.'),
                    $this->faqDeveloper('Kebayoran Village'),
                    $this->faqKpr('Chiara'),
                ],
                'map' => 'Kebayoran Village Bintaro Jaya, Pondok Aren',
            ],

            'navia-kebayoran-piazza' => [
                'meta_title'       => 'Rumah Navia Kebayoran Piazza Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Navia di Kebayoran Piazza, Bintaro Jaya: rumah dua lantai bergaya Jepang dengan fitur smart home, tipe Navia 5, 6, dan 7. Tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah dua lantai bergaya Jepang dengan fitur smart home di distrik Kebayoran.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Navia adalah tipe rumah di Kebayoran Piazza, salah satu cluster di distrik Kebayoran, Bintaro Jaya, Pondok Aren, Tangerang Selatan. Halaman resmi Bintaro Jaya menggambarkan Kebayoran Piazza sebagai rumah dua lantai bergaya Jepang dengan fitur smart home.

Tipe yang tersedia: Navia 5 (luas tanah 60 m², bangunan 74 m², 3 kamar tidur, parkir komunal), Navia 6 (83 m² / 83 m², 3 kamar tidur), dan Navia 7 (97 m² / 106 m², 3+1 kamar tidur). Navia 6 dan 7 sudah dengan carport dua mobil di depan rumah.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_keb', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('upj', 'bxc', 'premier', 'rspi'),
                'faqs'       => [
                    $this->faq('Apakah Navia 5 punya carport sendiri?', 'Tidak. Menurut data resmi, Navia 5 memakai parkir komunal. Navia 6 dan Navia 7 punya carport untuk dua mobil.'),
                    $this->faqDeveloper('Kebayoran Piazza'),
                    $this->faqKpr('Navia'),
                ],
                'map' => 'Kebayoran Piazza Bintaro Jaya, Pondok Aren',
            ],

            'nordic-kebayoran-harmony' => [
                'meta_title'       => 'Rumah Nordic Kebayoran Harmony Bintaro | Bintaro Land',
                'meta_description' => 'Nordic di Kebayoran Harmony, Bintaro Jaya: rumah dua lantai kompak, lebar 5 sampai 7 meter, 2 sampai 3+1 kamar. Lihat unit dan tanya stok ke kami.',
                'tagline'          => 'Rumah dua lantai kompak di Kebayoran Harmony, mulai lebar 5 meter.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Nordic adalah tipe rumah di Kebayoran Harmony, cluster di distrik Kebayoran, Bintaro Jaya, Pondok Aren, Tangerang Selatan.

Ukurannya kompak dan seluruhnya dua lantai: Nordic 5x12 (luas tanah 60 m², bangunan 57 m², 2 kamar tidur), Nordic 6x12 (bangunan 65 m², 2 kamar tidur), Nordic 6x13 (78 m² / 72 m², 3 kamar tidur), dan Nordic 7x12 (84 m² / 92 m², 3+1 kamar tidur). Pilihan yang pas untuk pembeli rumah pertama atau pasangan muda yang ingin tinggal di distrik Kebayoran.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_keb', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('upj', 'bxc', 'premier', 'rspi'),
                'faqs'       => [
                    $this->faq('Tipe Nordic mana yang punya kamar paling banyak?', 'Nordic 7x12, dengan luas tanah 84 m², bangunan 92 m², dan 3+1 kamar tidur. Tipe 5x12 dan 6x12 punya 2 kamar tidur.'),
                    $this->faqDeveloper('Kebayoran Harmony'),
                    $this->faqKpr('Nordic'),
                ],
                'map' => 'Kebayoran Harmony Bintaro Jaya, Pondok Aren',
            ],

            'dharmawangsa-home' => [
                'meta_title'       => 'Rumah Dharmawangsa Home Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Dharmawangsa Home di CBD Sektor 7 Bintaro Jaya: rumah premium tiga lantai, luas tanah 170–204 m², 4+1 kamar. Lihat unit dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Kawasan rumah premium tiga lantai di CBD Sektor 7 Bintaro Jaya.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Dharmawangsa Home adalah kawasan hunian premium yang dikembangkan PT Jaya Real Property di CBD Sektor 7 Bintaro Jaya, Pondok Aren, Tangerang Selatan. Saat diperkenalkan, kawasan ini direncanakan berisi 173 unit di atas lahan sekitar 7 hektare. Di dalamnya juga ada tipe Nivara dan Naraya.

Rumah tipe Dharmawangsa seluruhnya tiga lantai dengan 4+1 kamar tidur: Dharmawangsa 10 (luas tanah 170 m², bangunan 248 m²), Dharmawangsa 12 (204 m² / 294 m²), Aruna (170 m² / 280 m²), dan Avanti (204 m² / 333 m²). Letaknya di CBD membuat pusat belanja, kampus, dan rumah sakit di Sektor 7 berada di lingkungan yang sama.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_cbd', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('bxc', 'premier', 'upj', 'rspi'),
                'faqs'       => [
                    $this->faq('Berapa lantai rumah di Dharmawangsa Home?', 'Semua tipe Dharmawangsa, Aruna, dan Avanti tiga lantai, dengan luas bangunan 248–333 m².'),
                    $this->faq('Apa hubungan Dharmawangsa Home dengan Nivara dan Naraya?', 'Nivara dan Naraya adalah tipe rumah di dalam kawasan Dharmawangsa Home, sama-sama tiga lantai dengan kavling lebar 8 dan 10 meter.'),
                    $this->faqKpr('Dharmawangsa Home'),
                ],
                'map' => 'Dharmawangsa Home Bintaro Jaya, Pondok Aren',
            ],

            'nivara-dharmawangsa' => [
                'meta_title'       => 'Rumah Nivara Dharmawangsa Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Nivara di Dharmawangsa Home, CBD Sektor 7 Bintaro Jaya: rumah tiga lantai tipe Nivara 8 dan Nivara 10, 4+1 kamar. Tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah tiga lantai di kawasan Dharmawangsa Home, CBD Sektor 7 Bintaro Jaya.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Nivara adalah tipe rumah di kawasan Dharmawangsa Home, CBD Sektor 7 Bintaro Jaya, Pondok Aren, Tangerang Selatan.

Ada dua tipe, keduanya tiga lantai dengan 4+1 kamar tidur dan 6+1 kamar mandi: Nivara 8 (luas tanah 136 m², bangunan 212 m², carport dua mobil) dan Nivara 10 (170 m² / 269 m², carport tiga mobil). Jumlah kamar mandi yang hampir sama dengan kamar tidur membuat setiap kamar bisa punya kamar mandi sendiri.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_cbd', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('bxc', 'premier', 'upj', 'rspi'),
                'faqs'       => [
                    $this->faq('Apa beda Nivara dan Naraya?', 'Keduanya tiga lantai di Dharmawangsa Home dengan lebar 8 dan 10 meter. Nivara punya 4+1 kamar tidur, Naraya 5+1 kamar tidur dengan bangunan sedikit lebih besar.'),
                    $this->faqDeveloper('Nivara'),
                    $this->faqKpr('Nivara'),
                ],
                'map' => 'Dharmawangsa Home Bintaro Jaya, Pondok Aren',
            ],

            'naraya-dharmawangsa' => [
                'meta_title'       => 'Rumah Naraya Dharmawangsa Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Naraya di Dharmawangsa Home, CBD Sektor 7 Bintaro Jaya: rumah tiga lantai 5+1 kamar, tipe Naraya 8 dan Naraya 10. Tanya ketersediaan unit ke kami.',
                'tagline'          => 'Rumah tiga lantai dengan 5+1 kamar tidur di kawasan Dharmawangsa Home.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Naraya adalah tipe rumah di kawasan Dharmawangsa Home, CBD Sektor 7 Bintaro Jaya, Pondok Aren, Tangerang Selatan.

Dua tipe yang tersedia sama-sama tiga lantai dengan 5+1 kamar tidur dan 6+1 kamar mandi: Naraya 8 (luas tanah 136 m², bangunan 234 m², carport dua mobil) dan Naraya 10 (170 m² / 284 m², carport tiga mobil). Dengan jumlah kamar terbanyak di antara tipe Dharmawangsa Home, Naraya cocok untuk keluarga besar atau rumah yang juga menampung orang tua.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_cbd', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('bxc', 'premier', 'upj', 'rspi'),
                'faqs'       => [
                    $this->faq('Berapa kamar tidur rumah Naraya?', 'Kedua tipe Naraya punya 5+1 kamar tidur dan 6+1 kamar mandi, dengan luas bangunan 234 m² (Naraya 8) dan 284 m² (Naraya 10).'),
                    $this->faqDeveloper('Naraya'),
                    $this->faqKpr('Naraya'),
                ],
                'map' => 'Dharmawangsa Home Bintaro Jaya, Pondok Aren',
            ],

            // ── Sektor 9 & Menteng ─────────────────────────────────────
            '9-home' => [
                'meta_title'       => 'Nine Home (9 Home) Sektor 9 Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Nine Home di Sektor 9 Bintaro Jaya: rumah dua lantai tipe 6x12, 6x13, dan 6x15, 3 sampai 3+1 kamar. Tanya ketersediaan unit ke Bintaro Land Property.',
                'tagline'          => 'Cluster rumah dua lantai di Sektor 9 Bintaro Jaya dengan tiga pilihan panjang kavling.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Nine Home (juga ditulis 9 Home) adalah cluster rumah dua lantai di Sektor 9 Bintaro Jaya, wilayah Pondok Pucung, Pondok Aren, Tangerang Selatan. Sektor 9 termasuk kawasan hunian terbesar di Bintaro Jaya dan menjadi lokasi British School Jakarta serta Jakarta Japanese School.

Semua tipe berlebar 6 meter dengan carport dua mobil: 6x12 (luas tanah 72 m², bangunan 84 m², 3 kamar tidur), 6x13 (78 m² / 98 m², 3+1 kamar tidur), dan 6x15 (90 m² / 109 m², 3+1 kamar tidur). Pilihan rumah baru di Sektor 9 untuk keluarga muda dengan luas tanah di bawah 100 m².
TXT,
                'access'     => $this->access('tol_aren', 'krl_jm', 'krl_pr', 'royaltrans'),
                'facilities' => $this->facilities('sekolah9', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apakah Nine Home dan 9 Home sama?', 'Sama. Nama resminya Nine Home, dan sering ditulis 9 Home karena berada di Sektor 9 Bintaro Jaya.'),
                    $this->faqDeveloper('Nine Home'),
                    $this->faqKpr('Nine Home'),
                ],
                'map' => 'Bintaro Jaya Sektor 9, Pondok Aren',
            ],

            'wichita-bukit-menteng' => [
                'meta_title'       => 'Rumah Wichita Bukit Menteng Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Wichita di Bukit Menteng, Bintaro Jaya: rumah tiga lantai di atas tanah 300 m², bangunan 395 m², 5+1 kamar. Tanya ketersediaan unit ke Bintaro Land Property.',
                'tagline'          => 'Rumah tiga lantai di kavling 300 m², di distrik Menteng Bintaro.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Wichita adalah tipe rumah di Bukit Menteng, cluster di distrik Menteng Bintaro, Bintaro Jaya. Distrik ini berada di Kelurahan Pondok Ranji, Ciputat Timur, Tangerang Selatan, dan memiliki Taman Menteng, taman kawasan seluas sekitar 30 hektare.

Wichita hanya satu tipe dan termasuk yang terbesar di Bintaro Jaya: luas tanah 300 m², bangunan 395 m², tiga lantai, 5+1 kamar tidur, 5+1 kamar mandi, dan carport tiga mobil. Ditujukan untuk pembeli yang mencari rumah besar dengan halaman di lingkungan yang hijau.
TXT,
                'access'     => $this->access('krl_pr', 'tol_aren', 'krl_jm', 'damri'),
                'facilities' => $this->facilities('menteng', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Di mana lokasi Bukit Menteng?', 'Bukit Menteng adalah cluster di distrik Menteng Bintaro, Bintaro Jaya, yang secara administratif berada di Kelurahan Pondok Ranji, Ciputat Timur, Tangerang Selatan.'),
                    $this->faqDeveloper('Wichita'),
                    $this->faqKpr('Wichita'),
                ],
                'map' => 'Bukit Menteng Bintaro Jaya, Ciputat Timur',
            ],

            'kavling' => [
                'meta_title'       => 'Kavling Dijual di Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Daftar kavling atau tanah siap bangun di Bintaro Jaya dan sekitarnya. Cek legalitas, lebar muka, dan akses jalan bersama Bintaro Land Property.',
                'tagline'          => 'Tanah siap bangun di Bintaro Jaya dan sekitarnya, untuk dibangun sesuai kebutuhan sendiri.',
                'developer'        => null,
                'description'      => <<<'TXT'
Halaman ini memuat kavling atau tanah kosong siap bangun di kawasan Bintaro Jaya. Kavling cocok untuk pembeli yang ingin merancang rumah sendiri, atau sebagai investasi tanah di kota mandiri yang sudah berkembang sejak 1979.

Sebelum membeli kavling, beberapa hal yang perlu dicek: status sertifikat (SHM atau HGB), lebar muka dan bentuk tanah, lebar jalan di depan kavling, aturan bangunan dari pengelola kawasan atau pemerintah daerah, serta ketersediaan saluran air dan listrik. Harga kavling sering dihitung per meter persegi, jadi perhatikan apakah harga yang tercantum harga total atau per m².
TXT,
                'access'     => $this->access('tol_aren', 'tol_parigi', 'krl_jm', 'krl_pr'),
                'facilities' => $this->facilities('bxc', 'rspi', 'premier', 'upj'),
                'faqs'       => [
                    $this->faq('Apa yang perlu dicek sebelum membeli kavling?', 'Status sertifikat (SHM atau HGB), lebar muka dan bentuk tanah, lebar jalan di depannya, aturan bangunan yang berlaku, serta ketersediaan air dan listrik.'),
                    $this->faq('Apakah kavling bisa dibeli dengan KPR?', 'Pembelian tanah kosong umumnya memakai kredit kepemilikan tanah atau kavling, bukan KPR rumah, dan syaratnya berbeda di tiap bank. Kami bantu arahkan ke bank yang menyediakan.'),
                ],
                'map' => 'Bintaro Jaya, Tangerang Selatan',
            ],

            // ── Ruko ───────────────────────────────────────────────────
            'ruko-emerald-core' => [
                'meta_title'       => 'Ruko Emerald Core Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Ruko Emerald Core di Boulevard Bintaro Jaya: ruko tiga dan empat lantai, luas bangunan 219–343 m², tersedia unit sudut. Tanya ketersediaan unit ke kami.',
                'tagline'          => 'Ruko tiga dan empat lantai di Boulevard Bintaro Jaya, kawasan Emerald.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Emerald Core adalah kawasan ruko di Boulevard Bintaro Jaya, di kawasan Emerald, salah satu koridor komersial utama Bintaro Jaya.

Tipe yang tersedia menurut data resmi: Core 6 tiga lantai (luas bangunan 219 m²) dan empat lantai (295 m²), masing-masing ada versi sudut; Core 7 empat lantai (343 m²); dan Core 7.5 tiga lantai (246 m²). Ruko di koridor boulevard cocok untuk usaha yang mengandalkan lalu lintas kendaraan, seperti kantor cabang, klinik, atau restoran.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Berapa lantai ruko Emerald Core?', 'Tersedia tiga lantai dan empat lantai, dengan luas bangunan 219 m² sampai 343 m². Tipe Core 6 juga punya unit sudut.'),
                    $this->faqDeveloper('Emerald Core'),
                    $this->faq('Apakah ruko bisa dibeli dengan kredit?', 'Bisa, melalui kredit kepemilikan ruko (KPR ruko) di bank. Syarat dan uang mukanya biasanya berbeda dari KPR rumah, jadi kami sarankan konsultasi dulu.'),
                ],
                'map' => 'Emerald Core Bintaro Jaya',
            ],

            'ruko-botanica-avenue-2' => [
                'meta_title'       => 'Ruko Botanica Avenue Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Ruko Botanica Avenue di distrik Botanica, Bintaro Jaya: ruko baru tiga lantai di koridor boulevard. Lihat unit tersedia dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Ruko baru di koridor boulevard distrik Botanica, Bintaro Jaya.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Botanica Avenue adalah kawasan ruko di distrik Botanica, Bintaro Jaya, wilayah Parigi, Pondok Aren, Tangerang Selatan. Materi pemasarannya menempatkan ruko ini di jalan boulevard distrik baru Bintaro Jaya, tidak jauh dari area komersial Emerald.

Unit yang kami pasarkan saat ini berupa ruko tiga lantai. Lokasinya berdampingan dengan cluster hunian Botanica Aralia dan Botanica Bellisa, sehingga cocok untuk usaha yang melayani kebutuhan harian penghuni sekitar.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'krl_jm', 'damri'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apa beda Botanica Avenue dan Botanica Avenue 2?', 'Keduanya bagian dari kawasan ruko Botanica Avenue di distrik Botanica. Tanyakan ke kami blok dan tahap mana yang unitnya masih tersedia.'),
                    $this->faqDeveloper('Botanica Avenue'),
                    $this->faq('Apakah ruko bisa dibeli dengan kredit?', 'Bisa, melalui kredit kepemilikan ruko di bank. Syarat dan uang mukanya biasanya berbeda dari KPR rumah.'),
                ],
                'map' => 'Botanica Avenue Bintaro Jaya, Pondok Aren',
            ],

            'ruko-kebayoran-square' => [
                'meta_title'       => 'Ruko Kebayoran Square Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Ruko di Kebayoran Square, area komersial Bintaro Jaya. Tanyakan unit yang tersedia, ukuran, dan legalitasnya langsung ke Bintaro Land Property.',
                'tagline'          => 'Area ruko komersial di Bintaro Jaya.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
Kebayoran Square adalah salah satu area ruko komersial di Bintaro Jaya. Materi pemasaran ruko di sekitarnya menyebut Kebayoran Square berdekatan dengan kawasan komersial Emerald, termasuk Emerald Core dan Fresh Market Emerald Bintaro.

Informasi tipe ruko Kebayoran Square tidak tercantum di halaman resmi Bintaro Jaya saat kami cek pada Desember 2026, sehingga ukuran dan jumlah lantai mengikuti unit yang sedang dipasarkan. Hubungi kami untuk detail unit, legalitas, dan peruntukannya.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities' => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Berapa ukuran ruko di Kebayoran Square?', 'Ukurannya bervariasi per unit. Tanyakan ke kami detail luas tanah, luas bangunan, dan jumlah lantai unit yang sedang tersedia.'),
                    $this->faq('Apakah ruko bisa dibeli dengan kredit?', 'Bisa, melalui kredit kepemilikan ruko di bank. Syarat dan uang mukanya biasanya berbeda dari KPR rumah.'),
                ],
                'map' => 'Kebayoran Square Bintaro Jaya',
            ],

            'ruko-u-town-house' => [
                'meta_title'       => 'Ruko U-Town Avenue Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Ruko U-Town Avenue di Sektor 7 Bintaro Jaya: ruko tiga lantai, luas bangunan 166 m², dekat kawasan kampus. Tanya ketersediaan unit ke Bintaro Land Property.',
                'tagline'          => 'Ruko tiga lantai di Sektor 7 Bintaro Jaya, dekat kawasan kampus.',
                'developer'        => self::JRP,
                'description'      => <<<'TXT'
U-Town Avenue adalah kawasan ruko di Sektor 7 Bintaro Jaya, Pondok Aren, Tangerang Selatan, yang dipasarkan sebagai bagian dari kawasan pendidikan di sekitar Universitas Pembangunan Jaya.

Data resmi Bintaro Jaya mencantumkan ruko tiga lantai dengan luas bangunan 166 m². Lokasinya di dekat kampus membuat ruko ini cocok untuk usaha yang menyasar mahasiswa dan pekerja di CBD, seperti kafe, tempat makan, fotokopi, atau kursus.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_cbd', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('upj', 'bxc', 'premier'),
                'faqs'       => [
                    $this->faq('Apakah U-Town Avenue sama dengan U Town House?', 'Ya. Nama di data resmi Bintaro Jaya adalah U Town Avenue, kawasan ruko di Sektor 7.'),
                    $this->faqDeveloper('U-Town Avenue'),
                    $this->faq('Apakah ruko bisa dibeli dengan kredit?', 'Bisa, melalui kredit kepemilikan ruko di bank. Syarat dan uang mukanya biasanya berbeda dari KPR rumah.'),
                ],
                'map' => 'Bintaro Jaya Sektor 7, Pondok Aren',
            ],
        ];
    }

    private function secondaryPages(): array
    {
        $discoveryDesc = <<<'TXT'
Discovery Residences adalah salah satu distrik hunian di Bintaro Jaya, di Kelurahan Parigi Lama, Pondok Aren, Tangerang Selatan. Di dalamnya ada banyak cluster, antara lain Discovery Azzura, Alton, Cielo, Terra, Lumina, Amore, Fiore, Serenity, Flamine, Eola, Conserva, dan Riviera.

Halaman ini berisi rumah second dan rumah siap huni di distrik Discovery, di luar unit baru yang dijual langsung oleh developer. Karena cluster di Discovery dibangun bertahap, umur bangunan dan ukuran kavlingnya beragam, dari rumah kompak sampai rumah berkavling lebar. Kawasan ini terhubung dengan stasiun Jurangmangu lewat shuttle In-Trans Bintaro Jaya.
TXT;

        $emeraldDesc = <<<'TXT'
Emerald Bintaro adalah distrik di Bintaro Jaya yang berada di Kelurahan Parigi Lama, Pondok Aren, Tangerang Selatan, bersebelahan dengan distrik Discovery. Cluster huniannya antara lain Emerald Townhouse, Emerald Residence, Emerald Garden, Emerald Terrace, dan Emerald View.

Selain hunian, kawasan Emerald juga dikenal sebagai area komersial, termasuk Fresh Market Emerald Bintaro dan deretan ruko di sepanjang boulevard. Halaman ini berisi rumah second dan rumah siap huni di kawasan Emerald.
TXT;

        return [
            'botanica' => [
                'meta_title'       => 'Rumah Second di Botanica Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Rumah second dan siap huni di distrik Botanica, Bintaro Jaya: cluster Botanica Aralia dan Botanica Bellisa, dekat Tol Parigi. Tanya stok ke kami.',
                'tagline'          => 'Rumah second dan siap huni di distrik Botanica, Bintaro Jaya.',
                'description'      => <<<'TXT'
Botanica adalah distrik hunian di Bintaro Jaya, wilayah Parigi, Pondok Aren, Tangerang Selatan. Cluster yang sudah dibangun di distrik ini adalah Botanica Aralia dan Botanica Bellisa, dua-duanya rumah dua lantai dengan luas tanah 96 sampai 144 m².

Halaman ini berisi rumah second dan rumah siap huni di distrik Botanica. Untuk unit baru dari developer, lihat halaman Botanica Aralia dan Botanica Bellisa. Distrik Botanica berada dekat akses Gerbang Tol Parigi di Tol Kunciran–Serpong.
TXT,
                'access'     => $this->access('tol_parigi', 'tol_aren', 'krl_jm', 'damri'),
                'facilities' => $this->facilities('bxc', 'rspi', 'freshmkt'),
                'faqs'       => [
                    $this->faq('Cluster apa saja di distrik Botanica?', 'Botanica Aralia dan Botanica Bellisa. Botanica Aralia diperkenalkan sebagai cluster pertama dari empat cluster yang direncanakan di distrik ini.'),
                    $this->faqKpr('Botanica'),
                ],
                'map' => 'Botanica Bintaro Jaya, Pondok Aren',
            ],

            'discovery' => [
                'meta_title'       => 'Rumah Second di Discovery Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Rumah second dan siap huni di distrik Discovery Residences, Bintaro Jaya: Azzura, Alton, Flamine, Eola, Riviera, dan cluster lainnya. Tanya stok ke kami.',
                'tagline'          => 'Rumah second dan siap huni di distrik Discovery Residences, Bintaro Jaya.',
                'description'      => $discoveryDesc,
                'access'           => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities'       => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'             => [
                    $this->faq('Di mana lokasi Discovery Bintaro?', 'Distrik Discovery Residences berada di Kelurahan Parigi Lama, Kecamatan Pondok Aren, Tangerang Selatan, bagian dari kota mandiri Bintaro Jaya.'),
                    $this->faq('Bagaimana akses ke stasiun KRL dari Discovery?', 'Shuttle In-Trans Bintaro Jaya melayani rute Stasiun Jurangmangu – Distrik Emerald/Discovery.'),
                    $this->faqKpr('Discovery'),
                ],
                'map' => 'Discovery Residences Bintaro Jaya, Pondok Aren',
            ],

            'discovery-bintaro' => [
                'meta_title'       => 'Rumah Dijual di Discovery Bintaro | Bintaro Land',
                'meta_description' => 'Rumah dijual di Discovery Bintaro, Parigi Lama, Pondok Aren: unit second dan siap huni dari berbagai cluster Discovery Residences. Tanya stok ke kami.',
                'tagline'          => 'Pilihan rumah di Discovery Bintaro dari berbagai cluster dan ukuran.',
                'description'      => $discoveryDesc,
                'access'           => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities'       => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'             => [
                    $this->faq('Cluster apa saja yang ada di Discovery Bintaro?', 'Antara lain Discovery Azzura, Alton, Cielo, Terra, Lumina, Amore, Fiore, Serenity, Flamine, Eola, Conserva, dan Riviera.'),
                    $this->faq('Bagaimana akses tol dari Discovery Bintaro?', 'Bintaro Jaya terhubung dengan Tol Kunciran–Serpong lewat gerbang Parigi dan Tol Ulujami–Serpong lewat gerbang Pondok Aren.'),
                    $this->faqKpr('Discovery Bintaro'),
                ],
                'map' => 'Discovery Residences Bintaro Jaya, Pondok Aren',
            ],

            'emerald' => [
                'meta_title'       => 'Rumah Second di Emerald Bintaro Jaya | Bintaro Land',
                'meta_description' => 'Rumah second dan siap huni di kawasan Emerald, Bintaro Jaya: Emerald Townhouse, Residence, Garden, Terrace, dan View. Tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah second di kawasan Emerald, Bintaro Jaya, dekat area komersial.',
                'description'      => $emeraldDesc,
                'access'           => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities'       => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'             => [
                    $this->faq('Cluster apa saja di Emerald Bintaro?', 'Emerald Townhouse, Emerald Residence, Emerald Garden, Emerald Terrace, dan Emerald View.'),
                    $this->faqKpr('Emerald'),
                ],
                'map' => 'Emerald Bintaro, Pondok Aren',
            ],

            'emerald-bintaro' => [
                'meta_title'       => 'Rumah Dijual di Emerald Bintaro | Bintaro Land',
                'meta_description' => 'Rumah dijual di Emerald Bintaro, Parigi Lama, Pondok Aren: unit second dan siap huni dekat Fresh Market Emerald dan boulevard Bintaro Jaya. Tanya stok ke kami.',
                'tagline'          => 'Rumah siap huni di Emerald Bintaro, bersebelahan dengan distrik Discovery.',
                'description'      => $emeraldDesc,
                'access'           => $this->access('tol_parigi', 'tol_aren', 'intrans_ed', 'krl_jm'),
                'facilities'       => $this->facilities('freshmkt', 'bxc', 'rspi'),
                'faqs'             => [
                    $this->faq('Di mana lokasi Emerald Bintaro?', 'Di Kelurahan Parigi Lama, Kecamatan Pondok Aren, Tangerang Selatan, bagian dari Bintaro Jaya dan bersebelahan dengan distrik Discovery.'),
                    $this->faqKpr('Emerald Bintaro'),
                ],
                'map' => 'Emerald Bintaro, Pondok Aren',
            ],

            'graha-raya' => [
                'meta_title'       => 'Rumah Dijual di Graha Raya Bintaro | Bintaro Land',
                'meta_description' => 'Rumah dijual dan disewakan di Graha Raya Bintaro, Serpong Utara dan Tangerang: Carissa, Celesta, Fortune District, dan cluster lainnya. Tanya stok ke kami.',
                'tagline'          => 'Rumah di Graha Raya Bintaro, kawasan pengembangan Bintaro Jaya di sisi barat.',
                'description'      => <<<'TXT'
Graha Raya Bintaro adalah kawasan hunian yang kini menjadi bagian dari Bintaro Jaya. Awalnya dibangun pada 1990-an dengan nama Kebayoran Regency, lalu diambil alih PT Jaya Real Property dan digabungkan ke kota mandiri Bintaro Jaya.

Wilayahnya melintasi dua kota: Kelurahan Paku Jaya dan Pondok Jagung Timur di Serpong Utara, Tangerang Selatan, serta Tajur (Ciledug) dan Sudimara Pinang (Pinang) di Kota Tangerang. Cluster di dalamnya antara lain Carissa, Celesta, Adena, Catalina, Bougenvillea Loka, Dahlia Loka, Flamboyan Loka, Silktown, dan Fortune District. Di halaman ini kami tampilkan rumah dijual maupun disewakan di Graha Raya.
TXT,
                'access'     => $this->access('intrans_gr', 'krl_jm', 'tol_parigi', 'tol_aren'),
                'facilities' => $this->facilities('pasargr', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apakah Graha Raya termasuk Bintaro Jaya?', 'Ya. Graha Raya Bintaro awalnya bernama Kebayoran Regency, lalu diambil alih PT Jaya Real Property dan digabungkan ke kota mandiri Bintaro Jaya.'),
                    $this->faq('Graha Raya masuk kota mana?', 'Sebagian di Serpong Utara, Tangerang Selatan (Paku Jaya dan Pondok Jagung Timur), sebagian di Kota Tangerang (Tajur, Ciledug, dan Sudimara Pinang, Pinang).'),
                    $this->faqKpr('Graha Raya'),
                ],
                'map' => 'Graha Raya Bintaro, Serpong Utara',
            ],

            'graha-taman' => [
                'meta_title'       => 'Rumah Dijual di Graha Taman Bintaro | Bintaro Land',
                'meta_description' => 'Rumah second dan siap huni di Graha Taman Bintaro, Pondok Aren, Tangerang Selatan. Lihat unit dijual dan disewakan, lalu tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah second di Graha Taman Bintaro, Pondok Aren.',
                'description'      => <<<'TXT'
Graha Taman Bintaro adalah kawasan hunian di Bintaro Jaya, Kecamatan Pondok Aren, Tangerang Selatan, yang terdiri dari Graha Taman Bintaro Timur dan Barat. Kawasan ini berdekatan dengan distrik Graha Bintaro di sisi barat Bintaro Jaya.

Halaman ini berisi rumah second, baik dijual maupun disewakan. Kawasan yang sudah lama berpenghuni seperti Graha Taman umumnya menawarkan rumah dengan lingkungan yang sudah terbentuk dan harga yang lebih beragam dibanding cluster baru.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_gr', 'krl_jm', 'krl_pr'),
                'facilities' => $this->facilities('pasargr', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apakah Graha Taman bagian dari Bintaro Jaya?', 'Ya. Graha Taman Bintaro tercatat sebagai salah satu kawasan hunian di Bintaro Jaya, Kecamatan Pondok Aren, Tangerang Selatan.'),
                    $this->faqKpr('Graha Taman'),
                ],
                'map' => 'Graha Taman Bintaro, Pondok Aren',
            ],

            'kebayoran-residence' => [
                'meta_title'       => 'Rumah di Kebayoran Residences Bintaro | Bintaro Land',
                'meta_description' => 'Rumah second dan siap huni di Kebayoran Residences, Bintaro Jaya: Kebayoran Infinity, Heights, Terrace, Garden, Villas, dan lainnya. Tanya stok ke kami.',
                'tagline'          => 'Rumah second di distrik Kebayoran Residences, Bintaro Jaya.',
                'description'      => <<<'TXT'
Kebayoran Residences adalah distrik hunian di Bintaro Jaya, Kelurahan Pondok Jaya, Pondok Aren, Tangerang Selatan. Cluster di dalamnya antara lain Kebayoran Infinity, Kebayoran Heights, Kebayoran Terrace, Kebayoran Garden, Kebayoran Villas, Kebayoran View, Kebayoran Essence, dan Kebayoran Symphony.

Halaman ini berisi rumah second dan rumah siap huni di distrik Kebayoran, dijual maupun disewakan. Distrik ini dilayani shuttle In-Trans Bintaro Jaya rute Stasiun Jurangmangu – Distrik Kebayoran.
TXT,
                'access'     => $this->access('intrans_keb', 'krl_jm', 'tol_aren', 'royaltrans'),
                'facilities' => $this->facilities('upj', 'bxc', 'premier', 'rspi'),
                'faqs'       => [
                    $this->faq('Cluster apa saja di Kebayoran Residences?', 'Antara lain Kebayoran Infinity, Heights, Terrace, Garden, Villas, View, Essence, dan Symphony.'),
                    $this->faq('Bagaimana akses ke stasiun KRL?', 'Shuttle In-Trans Bintaro Jaya melayani rute Stasiun Jurangmangu – Distrik Kebayoran.'),
                    $this->faqKpr('Kebayoran Residences'),
                ],
                'map' => 'Kebayoran Residences Bintaro Jaya, Pondok Aren',
            ],

            'menteng' => [
                'meta_title'       => 'Rumah Dijual di Menteng Bintaro | Bintaro Land',
                'meta_description' => 'Rumah second di distrik Menteng Bintaro, Pondok Ranji, Ciputat Timur: Menteng Residence, Menteng Garden, Bukit Menteng, dekat Taman Menteng. Tanya stok ke kami.',
                'tagline'          => 'Rumah di distrik Menteng Bintaro, dekat Taman Menteng seluas sekitar 30 hektare.',
                'description'      => <<<'TXT'
Menteng Bintaro adalah distrik hunian di Bintaro Jaya, Kelurahan Pondok Ranji, Ciputat Timur, Tangerang Selatan. Cluster di dalamnya antara lain Menteng Bintaro, Menteng Residence, Menteng Garden, dan Bukit Menteng.

Ciri utama distrik ini adalah Taman Menteng, taman kawasan seluas sekitar 30 hektare. Nama distriknya, seperti distrik lain di Bintaro Jaya, diambil dari nama kawasan di Jakarta. Halaman ini berisi rumah second dan rumah siap huni di Menteng Bintaro.
TXT,
                'access'     => $this->access('krl_pr', 'krl_jm', 'tol_aren', 'damri'),
                'facilities' => $this->facilities('menteng', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Di mana lokasi Menteng Bintaro?', 'Di Kelurahan Pondok Ranji, Kecamatan Ciputat Timur, Tangerang Selatan, bagian dari Bintaro Jaya.'),
                    $this->faqKpr('Menteng Bintaro'),
                ],
                'map' => 'Menteng Bintaro, Ciputat Timur',
            ],

            'puri-bintaro' => [
                'meta_title'       => 'Rumah Dijual di Puri Bintaro | Bintaro Land',
                'meta_description' => 'Rumah second di Puri Bintaro, Sawah Baru, Ciputat: Puri Townhouse, Puri Utara, Puri Selatan, Puri Mediteran, dan Taman Puri Bintaro. Tanya stok ke kami.',
                'tagline'          => 'Rumah second di kawasan Puri Bintaro, Ciputat.',
                'description'      => <<<'TXT'
Puri Bintaro adalah distrik hunian di Bintaro Jaya, Kelurahan Sawah Baru, Ciputat, Tangerang Selatan. Cluster di dalamnya antara lain Puri Townhouse, Puri Utara, Puri Selatan, Puri Mediteran, dan Taman Puri Bintaro, dengan Puri Club House sebagai salah satu fasilitas kawasan.

Halaman ini berisi rumah second dan rumah siap huni di Puri Bintaro. Sebagai kawasan yang sudah lama berpenghuni, lingkungannya sudah terbentuk dan pilihan rumahnya beragam.
TXT,
                'access'     => $this->access('krl_sd', 'krl_jm', 'tol_aren', 'tol_parigi'),
                'facilities' => array_merge(['Puri Club House'], $this->facilities('bxc', 'rspi')),
                'faqs'       => [
                    $this->faq('Di mana lokasi Puri Bintaro?', 'Di Kelurahan Sawah Baru, Kecamatan Ciputat, Tangerang Selatan, bagian dari Bintaro Jaya.'),
                    $this->faqKpr('Puri Bintaro'),
                ],
                'map' => 'Puri Bintaro, Sawah Baru, Ciputat',
            ],

            'sektor-1-2' => [
                'meta_title'       => 'Rumah Dijual di Bintaro Sektor 1 dan 2 | Bintaro Land',
                'meta_description' => 'Rumah second di Bintaro Jaya Sektor 1 (Pesanggrahan, Jakarta Selatan) dan Sektor 2 (Ciputat Timur). Lihat unit dijual dan disewakan, lalu tanya stok ke kami.',
                'tagline'          => 'Sektor tertua Bintaro Jaya, di perbatasan Jakarta Selatan dan Tangerang Selatan.',
                'description'      => <<<'TXT'
Sektor 1 dan 2 adalah bagian awal Bintaro Jaya. Sektor 1 berada di Kelurahan Bintaro, Pesanggrahan, Jakarta Selatan, satu-satunya sektor Bintaro Jaya yang masuk wilayah DKI Jakarta. Sektor 2 berada di Ciputat Timur, Tangerang Selatan (Rengas dan Pondok Ranji).

Seperti sektor lama lainnya, nama jalan dan kelompok huniannya memakai nama burung, misalnya Garuda, Cendrawasih, Merpati, Murai, Merak, dan Manyar di Sektor 1, serta Perkutut, Pelikan, Gelatik, Nuri, Kenari, dan Kutilang di Sektor 2. Rumah di sini umumnya rumah second di lingkungan yang sudah mapan, dengan akses Transjakarta 8E dari Sektor 1 ke Blok M.
TXT,
                'access'     => $this->access('tj8e', 'krl_pr', 'jorr', 'tol_aren'),
                'facilities' => $this->facilities('bxc', 'rspi', 'premier'),
                'faqs'       => [
                    $this->faq('Apakah Bintaro Sektor 1 masuk Jakarta?', 'Ya. Sektor 1 berada di Kelurahan Bintaro, Kecamatan Pesanggrahan, Jakarta Selatan. Sektor 2 dan sektor lainnya masuk Tangerang Selatan.'),
                    $this->faq('Apakah ada bus ke pusat Jakarta?', 'Ada Transjakarta rute 8E dari Bintaro Jaya Sektor 1 ke Blok M.'),
                    $this->faqKpr('Sektor 1 dan 2'),
                ],
                'map' => 'Bintaro Jaya Sektor 1, Pesanggrahan',
            ],

            'sektor-3-4' => [
                'meta_title'       => 'Rumah Dijual di Bintaro Sektor 3, 3A, dan 4 | Bintaro Land',
                'meta_description' => 'Rumah second di Bintaro Jaya Sektor 3, 3A, dan 4, Pondok Aren dan Ciputat Timur. Lihat unit dijual dan disewakan, lalu tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah second di Sektor 3, 3A, dan 4 Bintaro Jaya.',
                'description'      => <<<'TXT'
Sektor 3, 3A, dan 4 termasuk kawasan awal Bintaro Jaya. Sektor 3 berada di Kelurahan Pondok Betung, Pondok Aren, dengan kelompok hunian seperti Camar dan Pinguin. Sektor 3A memiliki kelompok hunian Mandar dan Kuricang, sedangkan Sektor 4 dengan Cucur berada di Pondok Karya, Pondok Aren.

Rumah di sektor-sektor ini umumnya rumah second dengan kavling yang beragam, di lingkungan yang sudah lama berpenghuni. Halaman ini berisi rumah dijual maupun disewakan di Sektor 3, 3A, dan 4.
TXT,
                'access'     => $this->access('krl_pr', 'krl_jm', 'tol_aren', 'jorr'),
                'facilities' => $this->facilities('plaza', 'bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Sektor 3 dan 4 Bintaro masuk kecamatan apa?', 'Sektor 3 dan Sektor 4 berada di Kecamatan Pondok Aren, Tangerang Selatan.'),
                    $this->faqKpr('Sektor 3 dan 4'),
                ],
                'map' => 'Bintaro Jaya Sektor 3, Pondok Aren',
            ],

            'sektor-5-6' => [
                'meta_title'       => 'Rumah Dijual di Bintaro Sektor 5 dan 6 | Bintaro Land',
                'meta_description' => 'Rumah second di Bintaro Jaya Sektor 5 dan 6, Jurang Mangu dan Pondok Ranji. Lihat unit dijual dan disewakan, lalu tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah second di Sektor 5 dan 6 Bintaro Jaya, Jurang Mangu dan Pondok Ranji.',
                'description'      => <<<'TXT'
Sektor 5 Bintaro Jaya tersebar di Kelurahan Jurang Mangu Timur dan Jurang Mangu Barat (Pondok Aren) serta Pondok Ranji (Ciputat Timur), dengan kelompok hunian seperti Puter, Pisok, Perkici, dan Puyuh. Sektor 6 berada di Jurang Mangu Barat, Pondok Aren.

Ini termasuk sektor dengan listing terbanyak di Bintaro Land Property. Rumahnya umumnya rumah second di lingkungan yang sudah terbentuk, dijual maupun disewakan, dengan ukuran dan harga yang beragam.
TXT,
                'access'     => $this->access('krl_jm', 'krl_pr', 'tol_aren', 'intrans_cbd'),
                'facilities' => $this->facilities('stan', 'bxc', 'rspi', 'premier'),
                'faqs'       => [
                    $this->faq('Sektor 5 dan 6 Bintaro masuk kelurahan apa?', 'Sektor 5 di Jurang Mangu Timur, Jurang Mangu Barat (Pondok Aren), dan Pondok Ranji (Ciputat Timur). Sektor 6 di Jurang Mangu Barat, Pondok Aren.'),
                    $this->faqKpr('Sektor 5 dan 6'),
                ],
                'map' => 'Bintaro Jaya Sektor 5, Pondok Aren',
            ],

            'sektor-8' => [
                'meta_title'       => 'Rumah Dijual di Bintaro Sektor 8 | Bintaro Land',
                'meta_description' => 'Rumah second di Bintaro Jaya Sektor 8 (River Park), Pondok Jaya, Pondok Aren. Lihat unit dijual dan disewakan, lalu tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah second di Sektor 8 Bintaro Jaya, kawasan River Park.',
                'description'      => <<<'TXT'
Sektor 8 Bintaro Jaya, dikenal dengan kawasan River Park, berada di Kelurahan Pondok Jaya, Pondok Aren, Tangerang Selatan. Letaknya tidak jauh dari CBD Sektor 7 yang menjadi pusat perkantoran, mal, dan apartemen Bintaro Jaya.

Halaman ini berisi rumah second dan rumah siap huni di Sektor 8, dijual maupun disewakan.
TXT,
                'access'     => $this->access('tol_aren', 'intrans_cbd', 'krl_jm', 'royaltrans'),
                'facilities' => $this->facilities('bxc', 'premier', 'upj', 'rspi'),
                'faqs'       => [
                    $this->faq('Sektor 8 Bintaro masuk kelurahan apa?', 'Kelurahan Pondok Jaya, Kecamatan Pondok Aren, Tangerang Selatan.'),
                    $this->faqKpr('Sektor 8'),
                ],
                'map' => 'Bintaro Jaya Sektor 8, Pondok Aren',
            ],

            'sektor-9' => [
                'meta_title'       => 'Rumah Dijual di Bintaro Sektor 9 | Bintaro Land',
                'meta_description' => 'Rumah second di Bintaro Jaya Sektor 9, Pondok Pucung, Pondok Aren, kawasan British School Jakarta. Lihat unit dijual dan disewakan, lalu tanya stok ke kami.',
                'tagline'          => 'Kawasan hunian besar di Pondok Pucung, lokasi sekolah internasional di Bintaro Jaya.',
                'description'      => <<<'TXT'
Sektor 9 Bintaro Jaya berada di Kelurahan Pondok Pucung, Pondok Aren, Tangerang Selatan. Kelompok huniannya antara lain Rajawali, Kasuari, Maleo, Flamingo, Mertilang, Kucica, Elang, dan Senayan, dan di sektor ini juga terdapat British School Jakarta serta Jakarta Japanese School.

Sektor 9 adalah area dengan listing terbanyak di Bintaro Land Property. Pilihannya luas, dari rumah kompak sampai rumah dengan tanah di atas 300 m², baik rumah second maupun rumah yang baru dibangun ulang. Untuk gambaran harga per luas tanah dan jumlah kamar, baca artikel kami tentang harga rumah dan KPR.
TXT,
                'access'     => $this->access('krl_jm', 'krl_pr', 'tol_aren', 'royaltrans'),
                'facilities' => $this->facilities('sekolah9', 'bxc', 'rspi', 'premier'),
                'faqs'       => [
                    $this->faq('Sektor 9 Bintaro masuk kelurahan apa?', 'Kelurahan Pondok Pucung, Kecamatan Pondok Aren, Tangerang Selatan.'),
                    $this->faq('Sekolah apa saja di Sektor 9?', 'British School Jakarta dan Jakarta Japanese School beralamat di Sektor 9 Bintaro Jaya.'),
                    $this->faqKpr('Sektor 9'),
                ],
                'map' => 'Bintaro Jaya Sektor 9, Pondok Aren',
            ],
        ];
    }

    private function outsidePages(): array
    {
        return [
            'pondok-aren' => [
                'meta_title'       => 'Rumah Dijual di Pondok Aren Tangerang Selatan | Bintaro Land',
                'meta_description' => 'Rumah dijual dan disewakan di Kecamatan Pondok Aren, Tangerang Selatan, di luar cluster Bintaro Jaya: Parigi, Pondok Kacang, dan sekitarnya. Tanya stok ke kami.',
                'tagline'          => 'Rumah di Kecamatan Pondok Aren, di sekitar kawasan Bintaro Jaya.',
                'description'      => <<<'TXT'
Pondok Aren adalah kecamatan di Tangerang Selatan yang menjadi lokasi sebagian besar kawasan Bintaro Jaya, termasuk CBD Sektor 7 serta Sektor 3 sampai 9. Di luar cluster Bintaro Jaya, kecamatan ini juga berisi banyak perumahan lain di kelurahan seperti Perigi Baru, Pondok Kacang Barat, Pondok Kacang Timur, dan Pondok Betung.

Halaman ini berisi rumah di Pondok Aren yang tidak masuk cluster Bintaro Jaya. Pilihan ini cocok bagi yang ingin dekat fasilitas Bintaro Jaya, seperti stasiun KRL, gerbang tol, dan mal, dengan pilihan harga dan ukuran yang lebih beragam.
TXT,
                'developer'  => null,
                'access'     => $this->access('tol_aren', 'tol_parigi', 'krl_jm', 'krl_pr'),
                'facilities' => $this->facilities('bxc', 'rspi', 'premier'),
                'faqs'       => [
                    $this->faq('Apakah rumah di halaman ini termasuk Bintaro Jaya?', 'Tidak. Halaman ini untuk rumah di Kecamatan Pondok Aren yang berada di luar cluster Bintaro Jaya. Untuk cluster Bintaro Jaya, lihat kategori Primary dan Secondary Bintaro Jaya.'),
                    $this->faqKpr('Pondok Aren'),
                ],
                'map' => 'Pondok Aren, Tangerang Selatan',
            ],

            'ciputat-pamulang' => [
                'meta_title'       => 'Rumah Dijual di Ciputat dan Pamulang | Bintaro Land',
                'meta_description' => 'Rumah dijual dan disewakan di Ciputat, Ciputat Timur, dan Pamulang, Tangerang Selatan, dekat Bintaro. Lihat unit dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah di Ciputat, Ciputat Timur, dan Pamulang, di selatan Bintaro.',
                'description'      => <<<'TXT'
Ciputat, Ciputat Timur, dan Pamulang adalah kecamatan di Tangerang Selatan yang berbatasan dengan Bintaro Jaya di sisi selatan. Sebagian kawasan Bintaro Jaya sendiri, seperti Sektor 2, Menteng Bintaro, dan Puri Bintaro, masuk wilayah Ciputat dan Ciputat Timur.

Halaman ini berisi rumah di ketiga kecamatan tersebut di luar cluster Bintaro Jaya, dijual maupun disewakan. Wilayah ini dilayani Tol Serpong–Cinere serta stasiun KRL di jalur Rangkasbitung.
TXT,
                'developer'  => null,
                'access'     => [
                    ['place' => 'Tol Serpong–Cinere', 'time' => 'Jalan tol'],
                    ...$this->access('krl_sd', 'krl_pr', 'tol_aren'),
                ],
                'facilities' => $this->facilities('bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Apakah Ciputat dan Pamulang termasuk Bintaro?', 'Kecamatannya berbeda, tetapi berbatasan langsung. Sebagian kawasan Bintaro Jaya, seperti Menteng Bintaro dan Puri Bintaro, bahkan berada di wilayah Ciputat dan Ciputat Timur.'),
                    $this->faqKpr('Ciputat dan Pamulang'),
                ],
                'map' => 'Ciputat, Tangerang Selatan',
            ],

            'jakarta-selatan' => [
                'meta_title'       => 'Rumah Dijual di Bintaro Jakarta Selatan | Bintaro Land',
                'meta_description' => 'Rumah dijual dan disewakan di Jakarta Selatan dekat Bintaro, seperti Pesanggrahan. Lihat unit tersedia dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah di sisi Jakarta Selatan dari kawasan Bintaro.',
                'description'      => <<<'TXT'
Kawasan Bintaro tidak hanya di Tangerang Selatan. Kelurahan Bintaro di Kecamatan Pesanggrahan, Jakarta Selatan, adalah lokasi Sektor 1 Bintaro Jaya, satu-satunya sektor yang masuk DKI Jakarta. Di sekitarnya banyak perumahan lain di wilayah Pesanggrahan dan kecamatan tetangganya.

Halaman ini berisi rumah di Jakarta Selatan dekat Bintaro, dijual maupun disewakan. Pilihan ini cocok bagi yang ingin alamat Jakarta, dengan akses ke fasilitas Bintaro Jaya maupun pusat Jakarta lewat Tol JORR dan Transjakarta.
TXT,
                'developer'  => null,
                'access'     => $this->access('jorr', 'tj8e', 'krl_pr', 'royaltrans'),
                'facilities' => $this->facilities('bxc', 'rspi'),
                'faqs'       => [
                    $this->faq('Bagian Bintaro mana yang masuk Jakarta Selatan?', 'Kelurahan Bintaro di Kecamatan Pesanggrahan, Jakarta Selatan, termasuk Sektor 1 Bintaro Jaya.'),
                    $this->faqKpr('Jakarta Selatan'),
                ],
                'map' => 'Bintaro, Pesanggrahan, Jakarta Selatan',
            ],

            'serpong-bsd' => [
                'meta_title'       => 'Rumah Dijual di Serpong dan BSD City | Bintaro Land',
                'meta_description' => 'Rumah dijual dan disewakan di Serpong, Serpong Utara, dan BSD City, Tangerang Selatan. Lihat unit tersedia dan tanya stok ke Bintaro Land Property.',
                'tagline'          => 'Rumah di Serpong dan BSD City, di barat Bintaro.',
                'description'      => <<<'TXT'
Serpong dan Serpong Utara adalah kecamatan di Tangerang Selatan di sisi barat Bintaro, tempat kota mandiri BSD City dan banyak perumahan lain berada. Bintaro Jaya dan Serpong terhubung langsung lewat Tol Ulujami–Serpong serta jalur KRL Rangkasbitung.

Halaman ini berisi rumah di Serpong dan BSD City yang kami pasarkan, dijual maupun disewakan. Wilayah ini cocok bagi yang bekerja atau bersekolah di kawasan Serpong, tetapi tetap ingin akses mudah ke Bintaro dan Jakarta.
TXT,
                'developer'  => null,
                'access'     => [
                    ['place' => 'Tol Ulujami–Serpong (Jakarta–Serpong)', 'time' => 'Jalan tol'],
                    ['place' => 'Stasiun KRL Serpong dan Rawa Buntu', 'time' => 'Commuter Line'],
                ],
                'facilities' => ['Pusat belanja dan perkantoran di BSD City'],
                'faqs'       => [
                    $this->faq('Bagaimana akses dari Serpong ke Bintaro?', 'Lewat Tol Ulujami–Serpong yang terhubung langsung ke Bintaro Jaya, atau dengan KRL jalur Rangkasbitung yang melewati stasiun di Bintaro.'),
                    $this->faqKpr('Serpong dan BSD'),
                ],
                'map' => 'BSD City, Serpong, Tangerang Selatan',
            ],

            'lainnya' => [
                'meta_title'       => 'Properti Lainnya di Sekitar Bintaro | Bintaro Land',
                'meta_description' => 'Properti di luar kawasan utama yang kami layani: Tangerang, Depok, Bogor, dan wilayah lain. Lihat unit tersedia dan tanya detailnya ke Bintaro Land Property.',
                'tagline'          => 'Properti di luar kawasan utama Bintaro yang juga kami pasarkan.',
                'description'      => <<<'TXT'
Selain Bintaro Jaya dan sekitarnya, Bintaro Land Property juga memasarkan properti di wilayah lain, misalnya di Tangerang, Depok, dan Bogor. Properti tersebut kami kumpulkan di halaman ini.

Lokasi, tipe, dan kondisi properti di halaman ini beragam. Detail lengkap ada di setiap listing, dan kami siap membantu cek legalitas serta mengatur jadwal survey.
TXT,
                'developer'  => null,
                'access'     => [
                    ['place' => 'Lokasi berbeda per listing', 'time' => 'Cek di detail properti'],
                ],
                'facilities' => ['Fasilitas sekitar tercantum di deskripsi tiap listing'],
                'faqs'       => [
                    $this->faq('Apakah Bintaro Land Property melayani properti di luar Bintaro?', 'Ya. Selain Bintaro Jaya dan sekitarnya, kami juga memasarkan properti di wilayah lain seperti Tangerang, Depok, dan Bogor.'),
                    $this->faqKpr('wilayah lain'),
                ],
                'map' => null,
            ],
        ];
    }
}

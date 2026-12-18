<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Support\ArticleHtml;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Tiga artikel awal seputar KPR (Desember 2026).
 *
 * Jalankan: php artisan db:seed --class=InitialArticlesSeeder
 * Aman dijalankan ulang: artikel dicari berdasarkan slug, tanggal terbit tidak diubah.
 * Gambar sampul ada di public/images/articles/covers/ (foto Unsplash, Unsplash License).
 */
class InitialArticlesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->articles() as $i => $data) {
            $article = Article::firstOrNew(['slug' => $data['slug']]);

            $article->fill([
                'title'            => $data['title'],
                'excerpt'          => $data['excerpt'],
                'body'             => ArticleHtml::clean($data['body']),
                'cover_image'      => 'covers/' . $data['slug'] . '.webp',
                'meta_title'       => $data['meta_title'],
                'meta_description' => $data['meta_description'],
                'status'           => Article::STATUS_PUBLISHED,
            ]);

            if (! $article->published_at) {
                // Urutan tampil: artikel pertama di daftar paling atas
                $article->published_at = now()->subMinutes($i);
            }

            $article->save();

            $categoryIds = Category::whereIn('slug', $data['projects'])->pluck('id');
            $article->categories()->sync($categoryIds);
        }

        Cache::forget('site.has_articles');
    }

    private function articles(): array
    {
        return [
            [
                'slug'             => 'gaji-berapa-untuk-kpr-rumah',
                'title'            => 'Gaji Berapa untuk KPR Rumah Rp 1 Miliar sampai Rp 5 Miliar? Hitungan 2026',
                'meta_title'       => 'Gaji Berapa untuk KPR Rumah Rp 1–5 Miliar? Hitungan 2026',
                'meta_description' => 'Cicilan dan gaji minimal untuk KPR rumah Rp 1–5 miliar (DP 10%, tenor 20 tahun, bunga 8–11%), plus gambaran rumah yang bisa didapat di Bintaro.',
                'excerpt'          => 'Hitungan cicilan dan gaji minimal untuk KPR rumah Rp 1–5 miliar, serta rumah seperti apa yang realistis didapat di Bintaro dengan budget tersebut.',
                // Sektor 9 & Botanica Arallia belum ditautkan: ada listing dengan harga/kategori
                // yang salah input sehingga "harga mulai" di kotak proyek tidak akurat.
                'projects'         => ['aira-discovery-riviera', 'botanica-bellisa', 'navia-kebayoran-piazza'],
                'body'             => <<<'HTML'
<p>Saat menilai pengajuan KPR, bank tidak mulai dari harga rumah, tetapi dari cicilan. Total cicilan umumnya dibatasi sekitar 30–40% dari penghasilan bulanan, termasuk cicilan lain yang sedang berjalan. Dari batas itu, harga rumah yang terjangkau bisa dihitung mundur.</p>

<h2>Asumsi hitungan</h2>
<ul>
<li><strong>DP 10%</strong>, jadi pinjaman 90% dari harga rumah. Bank Indonesia saat ini membolehkan KPR dengan DP 0% sampai akhir 2027, tetapi tidak semua bank memberikannya ke semua debitur, dan DP 0% membuat cicilan lebih besar.</li>
<li><strong>Tenor 20 tahun.</strong></li>
<li><strong>Bunga rata-rata 8% dan 11% per tahun.</strong> Bunga promo saat ini bisa di bawah 2%, tetapi biasanya hanya untuk 1–5 tahun pertama. Setelah itu berlaku bunga floating, yang pada November 2026 ada di kisaran 11–13,5% di bank-bank besar. Angka 8% mewakili skenario ringan, 11% skenario yang lebih aman.</li>
</ul>

<h2>Cicilan dan gaji minimal per harga rumah</h2>
<p>Gaji minimal di bawah dihitung dengan batas cicilan 30% dari penghasilan. Angka pertama memakai bunga 8%, angka kedua bunga 11%.</p>
<ul>
<li><strong>Rumah Rp 1 miliar:</strong> cicilan Rp 7,5–9,3 juta per bulan, gaji minimal Rp 25–31 juta</li>
<li><strong>Rumah Rp 1,5 miliar:</strong> cicilan Rp 11,3–13,9 juta, gaji minimal Rp 38–46 juta</li>
<li><strong>Rumah Rp 2 miliar:</strong> cicilan Rp 15,1–18,6 juta, gaji minimal Rp 50–62 juta</li>
<li><strong>Rumah Rp 2,5 miliar:</strong> cicilan Rp 18,8–23,2 juta, gaji minimal Rp 63–77 juta</li>
<li><strong>Rumah Rp 3 miliar:</strong> cicilan Rp 22,6–27,9 juta, gaji minimal Rp 75–93 juta</li>
<li><strong>Rumah Rp 4 miliar:</strong> cicilan Rp 30,1–37,2 juta, gaji minimal Rp 100–124 juta</li>
<li><strong>Rumah Rp 5 miliar:</strong> cicilan Rp 37,6–46,4 juta, gaji minimal Rp 125–155 juta</li>
</ul>
<p>Jika bank Anda memakai batas 40%, gaji minimalnya sekitar tiga perempat dari angka di atas. Penghasilan suami dan istri juga bisa digabung jika keduanya ikut sebagai debitur.</p>

<h3>Tenor 15 atau 20 tahun?</h3>
<p>Tenor yang lebih pendek membuat cicilan lebih besar, tetapi total bunganya jauh lebih kecil. Untuk rumah Rp 2 miliar dengan bunga 8%:</p>
<ul>
<li><strong>Tenor 20 tahun:</strong> cicilan Rp 15,1 juta, total bunga sekitar Rp 1,81 miliar</li>
<li><strong>Tenor 15 tahun:</strong> cicilan Rp 17,2 juta, total bunga sekitar Rp 1,30 miliar</li>
</ul>
<p>Selisih cicilan Rp 2,1 juta per bulan menghemat bunga sekitar Rp 500 juta. Jika cicilan tenor 15 tahun masih di bawah 30% penghasilan, pilihan ini lebih hemat.</p>

<h2>Gaji segini, dapat rumah seperti apa di Bintaro?</h2>
<p>Gambaran berikut diambil dari listing rumah dijual yang kami pasarkan di <a href="/kategori/sektor-9">Bintaro Sektor 9</a> dan cluster baru Bintaro Jaya per Desember 2026. Semua harga adalah harga penawaran.</p>
<ul>
<li><strong>Gaji sekitar Rp 50–60 juta (rumah sampai Rp 2 miliar):</strong> rumah di Sektor 9 dengan luas tanah umumnya sekitar 75 m² dan 3 kamar tidur. Pilihannya sedikit: hanya 9 dari 98 listing Sektor 9 kami yang harganya di bawah Rp 2 miliar.</li>
<li><strong>Gaji sekitar Rp 65–90 juta (rumah Rp 2,5–3 miliar):</strong> rumah di Sektor 9 dengan luas tanah sekitar 120 m² dan 4 kamar tidur, atau rumah baru di <a href="/kategori/aira-discovery-riviera">Aira – Discovery Riviera</a> (LT 72 m², 3 kamar) mulai Rp 2,71 miliar.</li>
<li><strong>Gaji sekitar Rp 90–125 juta (rumah Rp 3,5–4 miliar):</strong> rumah baru seperti <a href="/kategori/botanica-bellisa">Botanica Bellisa</a> Tipe 6 (LT 96 m², 4 kamar, Rp 3,5 miliar) atau <a href="/kategori/navia-kebayoran-piazza">Navia – Kebayoran Piazza</a> (LT 97 m², 3 kamar, Rp 3,56 miliar), atau rumah di Sektor 9 dengan luas tanah sekitar 140–150 m².</li>
<li><strong>Gaji di atas Rp 125 juta (rumah Rp 5 miliar ke atas):</strong> rumah dengan 5 kamar dan luas tanah 140 m² ke atas, misalnya <a href="/kategori/botanica-arallia">Botanica Arallia</a> (LT 144 m², Rp 5,57 miliar).</li>
</ul>

<h2>Supaya pengajuan lebih mudah disetujui</h2>
<ul>
<li><strong>Kurangi cicilan lain.</strong> Cicilan kendaraan, kartu kredit, dan paylater ikut dihitung dalam batas 30–40% tadi.</li>
<li><strong>Perbesar DP jika bisa.</strong> Setiap tambahan DP Rp 100 juta menurunkan cicilan sekitar Rp 0,8–1 juta per bulan untuk tenor 20 tahun.</li>
<li><strong>Cek riwayat kredit di SLIK OJK</strong> sebelum mengajukan. Tunggakan yang tercatat bisa membuat pengajuan ditolak.</li>
<li><strong>Hitung dengan bunga floating, bukan bunga promo.</strong> Pastikan cicilan tetap terbayar saat masa bunga tetap berakhir.</li>
</ul>
<p>Untuk menghitung dengan angka Anda sendiri, gunakan <a href="/simulasi-kpr">simulasi KPR</a> di website ini. Biaya di luar DP dan cicilan kami bahas di artikel <a href="/artikel/biaya-beli-rumah-selain-dp">biaya beli rumah selain DP</a>.</p>

<p><em>Sumber aturan DP: <a href="https://www.bi.go.id/id/publikasi/peraturan/Pages/PADG_402026.aspx">Bank Indonesia</a>. Data bunga floating: <a href="https://finansial.bisnis.com/read/20261125/90/2024398/bunga-kpr-floating-november-2026-bca-11-bank-lain-hingga-135">Bisnis.com, November 2026</a>. Foto sampul: Sasun Bughdaryan / Unsplash.</em></p>
HTML,
            ],
            [
                'slug'             => 'apa-itu-kpr',
                'title'            => 'Apa Itu KPR? Cara Kerja, Syarat, dan Tahapan Pengajuannya',
                'meta_title'       => 'Apa Itu KPR? Cara Kerja, Syarat & Tahapan Pengajuan (2026)',
                'meta_description' => 'Penjelasan KPR untuk pembeli rumah pertama: bunga fixed dan floating, aturan DP terbaru, dokumen yang disiapkan, dan tahapan sampai akad.',
                'excerpt'          => 'Cara kerja bunga fixed dan floating, aturan DP terbaru, dokumen yang perlu disiapkan, dan urutan proses dari pengajuan sampai akad kredit.',
                'projects'         => [],
                'body'             => <<<'HTML'
<p>KPR (Kredit Pemilikan Rumah) adalah pinjaman bank untuk membeli rumah, dengan rumah itu sendiri sebagai jaminannya. Anda membayar sebagian harga di awal sebagai uang muka (DP), bank melunasi sisanya ke penjual, lalu Anda mencicil ke bank selama tenor yang disepakati, biasanya 10–20 tahun. Selama KPR belum lunas, sertifikat rumah dipegang bank.</p>

<h2>Cara kerja bunga: fixed lalu floating</h2>
<p>Hampir semua KPR memakai dua tahap bunga:</p>
<ul>
<li><strong>Bunga tetap (fixed)</strong> di tahun-tahun awal. Selama periode ini cicilan tidak berubah. Bunga promo bisa sangat rendah, bahkan di bawah 2%, tetapi periodenya pendek, sering hanya 1–3 tahun.</li>
<li><strong>Bunga mengambang (floating)</strong> setelah masa fixed habis. Besarnya mengikuti kebijakan bank dan bisa naik atau turun. Pada November 2026, bunga floating KPR di bank-bank besar ada di kisaran 11–13,5%.</li>
</ul>
<p>Contoh: pinjaman Rp 1,8 miliar dengan tenor 20 tahun dan bunga fixed 5% selama 3 tahun. Cicilan awalnya sekitar Rp 11,9 juta per bulan. Saat masa fixed habis dan bunga menjadi 11%, sisa pinjaman sekitar Rp 1,63 miliar dihitung ulang, dan cicilannya naik menjadi sekitar Rp 17,7 juta.</p>
<p>Karena itu, bandingkan penawaran KPR dari bunga setelah masa promo dan lama periode fixed-nya, bukan dari angka promonya saja.</p>

<h2>Berapa DP yang dibutuhkan?</h2>
<p>Bank Indonesia membolehkan KPR hingga 100% dari harga rumah, artinya DP bisa 0%. Kebijakan ini diperpanjang sampai 31 Desember 2027. Namun angka itu batas maksimal, bukan kewajiban bank. Fasilitas ini hanya boleh diberikan bank yang rasio kredit macetnya memenuhi syarat, dan tiap bank tetap menilai kemampuan bayar calon debitur sebelum menentukan besar pinjaman.</p>
<p>DP yang lebih besar berarti cicilan lebih kecil dan peluang disetujui lebih tinggi.</p>

<h2>Syarat dan dokumen yang umumnya diminta</h2>
<p>Detailnya berbeda di tiap bank, tetapi dokumen berikut hampir selalu diminta:</p>
<ul>
<li><strong>Identitas:</strong> KTP pemohon dan pasangan, Kartu Keluarga, NPWP, dan surat nikah bagi yang sudah menikah.</li>
<li><strong>Karyawan:</strong> slip gaji 3 bulan terakhir, surat keterangan kerja, dan rekening koran 3–6 bulan terakhir.</li>
<li><strong>Pengusaha atau profesional:</strong> izin usaha seperti NIB, mutasi rekening 6–12 bulan, laporan keuangan, dan SPT pajak.</li>
<li><strong>Dokumen rumah:</strong> untuk rumah second, fotokopi sertifikat, IMB atau PBG, dan bukti bayar PBB terakhir. Untuk rumah baru, surat pemesanan dari developer.</li>
</ul>
<p>Pemohon umumnya harus berusia minimal 21 tahun atau sudah menikah. Usia saat KPR lunas juga dibatasi, biasanya sekitar 55 tahun untuk karyawan dan lebih tinggi untuk pengusaha. Batas pastinya tergantung bank.</p>

<h2>Tahapan dari pengajuan sampai serah terima</h2>
<ol>
<li><strong>Hitung kemampuan bayar.</strong> Pastikan total cicilan tidak melewati sekitar 30% penghasilan.</li>
<li><strong>Pilih rumah dan sepakati harga</strong> dengan penjual atau developer. Untuk rumah baru biasanya ada booking fee.</li>
<li><strong>Ajukan KPR</strong> ke satu atau beberapa bank dengan dokumen lengkap.</li>
<li><strong>Appraisal.</strong> Bank menilai harga rumah. Nilai ini menentukan pinjaman maksimal dan bisa lebih rendah dari harga jual. Selisihnya harus ditutup dengan DP.</li>
<li><strong>Persetujuan kredit.</strong> Jika disetujui, bank menerbitkan SP3K (Surat Penegasan Persetujuan Penyediaan Kredit) berisi plafon, bunga, tenor, dan rincian biaya.</li>
<li><strong>Akad kredit.</strong> Penandatanganan perjanjian kredit, akta jual beli (AJB), dan pengikatan jaminan di hadapan notaris/PPAT. Biaya-biaya KPR dibayar di tahap ini. Untuk rumah baru yang sertifikatnya belum dipecah, AJB bisa menyusul dan sementara dipakai PPJB.</li>
<li><strong>Pencairan dan serah terima.</strong> Bank membayar ke penjual, Anda menerima kunci, dan cicilan dimulai.</li>
</ol>

<h2>Rumah baru atau rumah second: bedanya untuk KPR</h2>
<ul>
<li><strong>Rumah baru dari developer</strong> biasanya sudah bekerja sama dengan bank tertentu, sehingga prosesnya lebih cepat dan sering ada promo bunga. Sepanjang 2026 juga berlaku insentif PPN ditanggung pemerintah untuk rumah baru siap huni seharga sampai Rp 5 miliar, penuh untuk Rp 2 miliar pertama.</li>
<li><strong>Rumah second</strong> lebih bebas dalam pilihan lokasi dan bisa langsung dihuni, tetapi bank memeriksa legalitasnya lebih teliti, dan hasil appraisal bisa lebih rendah dari harga yang diminta penjual.</li>
</ul>
<p>Langkah berikutnya: hitung <a href="/artikel/gaji-berapa-untuk-kpr-rumah">gaji dan cicilan yang dibutuhkan</a>, lalu siapkan <a href="/artikel/biaya-beli-rumah-selain-dp">biaya di luar DP</a>.</p>

<p><em>Sumber aturan DP: <a href="https://www.bi.go.id/id/publikasi/peraturan/Pages/PADG_402026.aspx">Bank Indonesia</a>. Insentif PPN: <a href="https://www.pajak.go.id/id/artikel/kabar-gembira-beli-rumah-diskon-ppn-100">Direktorat Jenderal Pajak</a>. Data bunga floating: <a href="https://finansial.bisnis.com/read/20261125/90/2024398/bunga-kpr-floating-november-2026-bca-11-bank-lain-hingga-135">Bisnis.com, November 2026</a>. Foto sampul: Jakub Żerdzicki / Unsplash.</em></p>
HTML,
            ],
            [
                'slug'             => 'biaya-beli-rumah-selain-dp',
                'title'            => 'Biaya Beli Rumah Selain DP: BPHTB, Notaris, dan Biaya KPR (Contoh Hitungan)',
                'meta_title'       => 'Biaya Beli Rumah Selain DP: BPHTB, Notaris & KPR (2026)',
                'meta_description' => 'Rincian biaya beli rumah di luar DP: BPHTB, notaris/PPAT, provisi KPR, appraisal, asuransi, dan PPN rumah baru, dengan contoh hitungan rumah Rp 2 miliar.',
                'excerpt'          => 'Selain DP, siapkan sekitar 6–8% dari harga rumah untuk pajak dan biaya transaksi. Berikut rinciannya dan contoh hitungan untuk rumah Rp 2 miliar.',
                'projects'         => [],
                'body'             => <<<'HTML'
<p>Banyak pembeli hanya menyiapkan DP, lalu kaget saat diminta membayar pajak dan biaya lain menjelang akad. Untuk rumah second dengan KPR, biaya di luar DP biasanya sekitar 6–8% dari harga rumah. Untuk rumah Rp 2 miliar, itu berarti Rp 130–160 juta yang harus tersedia secara tunai.</p>

<h2>Biaya yang ditanggung pembeli</h2>

<h3>1. BPHTB</h3>
<p>Bea Perolehan Hak atas Tanah dan Bangunan adalah pajak daerah atas pembelian rumah, dengan tarif 5%. Rumusnya:</p>
<p><strong>BPHTB = 5% × (harga transaksi − NPOPTKP)</strong></p>
<p>NPOPTKP adalah nilai yang tidak dikenai pajak dan ditetapkan masing-masing daerah. Untuk Tangerang Selatan, angka yang umum dipakai dalam perhitungan adalah Rp 60 juta. Pastikan angka terbaru ke PPAT atau Bapenda, karena bisa berubah lewat peraturan daerah.</p>
<p>Di Tangerang Selatan, perda pajak daerah yang baru menetapkan BPHTB atas jual beli sudah terutang sejak PPJB ditandatangani, bukan baru saat AJB. Ini penting untuk pembelian rumah baru yang AJB-nya dilakukan belakangan: siapkan dana BPHTB lebih awal.</p>

<h3>2. Notaris/PPAT</h3>
<p>Biaya pembuatan akta jual beli (AJB), balik nama sertifikat, dan pengikatan jaminan KPR umumnya sekitar 0,5–1% dari harga rumah. Minta rinciannya per pos sebelum akad.</p>

<h3>3. Biaya KPR dari bank</h3>
<ul>
<li><strong>Provisi:</strong> umumnya sekitar 1% dari pinjaman, tetapi bervariasi antarbank, dari 0,5% sampai 3%.</li>
<li><strong>Administrasi:</strong> sekitar Rp 500 ribu–1,5 juta.</li>
<li><strong>Appraisal:</strong> sekitar Rp 300 ribu–1,5 juta.</li>
<li><strong>Asuransi jiwa:</strong> sekitar 0,3–1% dari pinjaman, tergantung usia dan tenor.</li>
<li><strong>Asuransi kebakaran:</strong> sekitar Rp 300–500 ribu per tahun.</li>
</ul>
<p>Sebagian bank menghapus biaya provisi, administrasi, atau appraisal dalam program promo. Bandingkan totalnya, bukan hanya bunganya.</p>

<h3>4. PPN untuk rumah baru</h3>
<p>Pembelian rumah baru dari developer dikenai PPN. Sepanjang 2026, pemerintah menanggung PPN untuk rumah baru siap huni seharga sampai Rp 5 miliar: penuh untuk Rp 2 miliar pertama, sedangkan selisih harga di atasnya tetap dikenai PPN. Rumah di atas Rp 5 miliar tidak mendapat fasilitas ini. Minta developer mencantumkan besaran PPN di surat pemesanan.</p>
<p>Rumah second yang dibeli dari perorangan tidak dikenai PPN.</p>

<h2>Contoh hitungan: rumah second Rp 2 miliar di Tangerang Selatan</h2>
<p>Pembelian dengan DP 10% (Rp 200 juta) dan KPR Rp 1,8 miliar:</p>
<ul>
<li><strong>BPHTB:</strong> 5% × (Rp 2 miliar − Rp 60 juta) = Rp 97 juta</li>
<li><strong>Notaris/PPAT:</strong> Rp 10–20 juta</li>
<li><strong>Provisi KPR (1%):</strong> Rp 18 juta</li>
<li><strong>Administrasi dan appraisal:</strong> Rp 1–3 juta</li>
<li><strong>Asuransi jiwa dan kebakaran:</strong> Rp 5,7–18,5 juta</li>
</ul>
<p><strong>Total biaya di luar DP: sekitar Rp 132–157 juta</strong>, atau 6,6–7,8% dari harga rumah. Ditambah DP, dana tunai yang perlu disiapkan sekitar Rp 330–360 juta.</p>
<p>BPHTB adalah pos terbesar, sekitar dua pertiga sampai tiga perempat dari total biaya. Jika developer atau penjual menawarkan promo "free BPHTB", nilainya jauh lebih besar daripada potongan biaya lain.</p>

<h2>Biaya yang ditanggung penjual</h2>
<p>Penjual membayar PPh atas penjualan rumah sebesar 2,5% dari harga transaksi. Pastikan pembagian biaya ini tertulis jelas di kesepakatan, karena dalam negosiasi kadang ada permintaan agar pembeli ikut menanggungnya.</p>

<h2>Biaya setelah rumah jadi milik Anda</h2>
<ul>
<li><strong>PBB</strong> dibayar setiap tahun.</li>
<li><strong>Iuran lingkungan atau IPL</strong> untuk keamanan, kebersihan, dan fasilitas cluster, dibayar bulanan.</li>
<li><strong>Dana perbaikan</strong> untuk rumah second, terutama atap, saluran air, dan instalasi listrik.</li>
</ul>
<p>Untuk menghitung cicilan bulanannya, lihat artikel <a href="/artikel/gaji-berapa-untuk-kpr-rumah">gaji berapa untuk KPR rumah</a> atau gunakan <a href="/simulasi-kpr">simulasi KPR</a>.</p>

<p><em>Sumber: insentif PPN dari <a href="https://www.pajak.go.id/id/artikel/kabar-gembira-beli-rumah-diskon-ppn-100">Direktorat Jenderal Pajak</a>; BPHTB terutang saat PPJB di Tangerang Selatan dari <a href="https://news.ddtc.co.id/berita/daerah/1802181/bphtb-kini-terutang-saat-ppjb-jadi-peluang-peningkatan-penerimaan">DDTCNews</a>; kisaran biaya KPR dari <a href="https://www.detik.com/properti/tips-dan-panduan/d-7892942/ketahui-11-biaya-yang-perlu-disiapkan-untuk-membeli-rumah-kpr">detikProperti</a>. Foto sampul: Gabrielle Henderson / Unsplash.</em></p>
HTML,
            ],
        ];
    }
}

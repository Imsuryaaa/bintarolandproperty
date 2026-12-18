<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'group_type',
        'parent_id',
        // SEO fields for Google Ads Quality Score
        'meta_title',
        'meta_description',
        // Banner copywriting (above listing grid)
        'banner_headline',
        'banner_subtext',
        'banner_badge',
        // WhatsApp conversion
        'wa_message_template',
        // Konten halaman proyek / area
        'tagline',
        'developer',
        'description',
        'access_points',
        'facilities',
        'faqs',
        'map_query',
    ];

    protected $casts = [
        'access_points' => 'array',
        'facilities'    => 'array',
        'faqs'          => 'array',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    /**
     * Label grup untuk ditampilkan (Primary / Secondary / Luar Bintaro).
     */
    public const GROUP_LABELS = [
        'primary'      => 'Primary Bintaro Jaya',
        'secondary'    => 'Secondary Bintaro Jaya',
        'luar_bintaro' => 'Diluar Bintaro Jaya',
    ];

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The properties that belong to this category.
     */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class)
            ->withTimestamps();
    }

    /**
     * Get the sub-categories for this category.
     */
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Get the parent category for this category.
     */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Build the WhatsApp pre-filled message for this category.
     * Falls back to a generic message if no template is set.
     */
    public function getWhatsappMessage(): string
    {
        if ($this->wa_message_template) {
            return str_replace('{category_name}', $this->name, $this->wa_message_template);
        }

        return "Halo Bintaro Land Property, saya tertarik dengan properti di *{$this->name}*. Mohon informasi lebih lanjut.";
    }

    /**
     * Build the full WhatsApp URL for this category.
     */
    public function getWhatsappUrl(): string
    {
        $phone = env('WHATSAPP_NUMBER', '6281234567890');
        return 'https://wa.me/' . $phone . '?text=' . urlencode($this->getWhatsappMessage());
    }

    /**
     * Artikel yang membahas proyek/area ini.
     */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    /**
     * Get the effective meta title (falls back to a generated one).
     */
    public function getEffectiveMetaTitle(): string
    {
        return $this->meta_title
            ?: "Jual Properti {$this->name} – Harga Terbaik | Bintaro Land Property";
    }

    /**
     * Get the effective meta description (falls back to a generated one).
     * Jika $priceFrom diberikan, deskripsi otomatis menyebut harga mulai & jumlah unit.
     */
    public function getEffectiveMetaDescription(?float $priceFrom = null, int $unitCount = 0): string
    {
        if ($this->meta_description) {
            return $this->meta_description;
        }

        if ($priceFrom && $unitCount > 0) {
            return "{$unitCount} properti dijual di {$this->name}, harga mulai " . Property::shortPrice($priceFrom)
                . ". Lihat foto, spesifikasi, dan tanya stok langsung ke agen Bintaro Land Property.";
        }

        return "Temukan pilihan properti terbaik di {$this->name}. Hubungi Bintaro Land Property untuk info harga, spesifikasi, dan promo eksklusif.";
    }

    /**
     * Deskripsi dipecah per paragraf (dipisah baris kosong).
     */
    public function descriptionParagraphs(): array
    {
        if (! $this->description) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/\R\s*\R/', $this->description))
        ));
    }

    /**
     * Bagian konten halaman yang sudah diisi — untuk indikator di admin.
     *
     * @return array{items: array<string, bool>, filled: int, total: int, status: string}
     *         status: kosong | sebagian | lengkap
     */
    public function contentCompleteness(): array
    {
        $items = [
            'Judul SEO'       => filled($this->meta_title),
            'Deskripsi SEO'   => filled($this->meta_description),
            'Kalimat pembuka' => filled($this->tagline),
            'Tentang proyek'  => filled($this->description),
            'Lokasi & akses'  => ! empty($this->access_points),
            'Fasilitas'       => ! empty($this->facilities),
            'FAQ'             => ! empty($this->faqs),
        ];

        $filled = count(array_filter($items));
        $total  = count($items);

        return [
            'items'  => $items,
            'filled' => $filled,
            'total'  => $total,
            'status' => $filled === 0 ? 'kosong' : ($filled === $total ? 'lengkap' : 'sebagian'),
        ];
    }
}

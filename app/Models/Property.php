<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_code',
        'property_type',
        'listing_type',
        'rent_period',
        'price_type',
        'property_condition',
        'title',
        'slug',
        'price',
        'description',
        'bedrooms',
        'bathrooms',
        'floors',
        'garages',
        'carports',
        'land_area',
        'build_area',
        'province',
        'city',
        'district',
        'complex_name',
        'street_name',
        'is_featured',
        'catalog_themes',
    ];

    /**
     * Thematic catalog definitions — single source of truth.
     * Used by: KatalogController, admin form, sitemap, homepage cards.
     */
    public const CATALOG_THEMES = [
        'dekat-stasiun'      => ['label' => '🚉 Dekat Stasiun KRL',        'desc' => 'Properti dalam jarak tempuh < 10 menit ke stasiun KRL'],
        'budget-2-miliar'    => ['label' => '💰 Budget ≤ 2 Miliar',         'desc' => 'Properti dengan harga maksimal Rp 2.000.000.000'],
        'ready-stock'        => ['label' => '🏠 Ready Stock / Siap Huni',   'desc' => 'Unit tersedia langsung, bisa langsung KPR & huni'],
        'investasi-properti' => ['label' => '📈 Cocok untuk Investasi',     'desc' => 'Kavling, ruko, atau hunian dengan potensi ROI tinggi'],
        'hotsale-terbatas'   => ['label' => '🔥 Hotsale / Penawaran Spesial','desc' => 'Penawaran terbatas dengan promo/bonus eksklusif'],
    ];

    /**
     * Berapa hari label "Turun Harga" tampil setelah harga diturunkan.
     */
    public const PRICE_DROP_DAYS = 7;

    /**
     * Defines all property types and which spec fields are visible for each.
     * Keys: type slug, Values: array of active field names.
     */
    public const TYPES = [
        'rumah'       => ['label' => 'Rumah',       'icon' => '🏠', 'fields' => ['bedrooms','bathrooms','floors','garages','carports','land_area','build_area']],
        'apartemen'   => ['label' => 'Apartemen',   'icon' => '🏢', 'fields' => ['bedrooms','bathrooms','floors','build_area']],
        'tanah'       => ['label' => 'Tanah',       'icon' => '🌿', 'fields' => ['land_area']],
        'ruko'        => ['label' => 'Ruko',        'icon' => '🏪', 'fields' => ['floors','garages','land_area','build_area']],
        'kost'        => ['label' => 'Kost',        'icon' => '🛏️', 'fields' => ['bedrooms','bathrooms','floors','land_area','build_area']],
        'villa'       => ['label' => 'Villa',       'icon' => '🏡', 'fields' => ['bedrooms','bathrooms','floors','garages','carports','land_area','build_area']],
        'hotel'       => ['label' => 'Hotel',       'icon' => '🏨', 'fields' => ['floors','land_area','build_area']],
        'pabrik'      => ['label' => 'Pabrik',      'icon' => '🏭', 'fields' => ['floors','garages','land_area','build_area']],
        'gudang'      => ['label' => 'Gudang',      'icon' => '🏗️', 'fields' => ['floors','garages','land_area','build_area']],
        'perkantoran' => ['label' => 'Perkantoran', 'icon' => '🏛️', 'fields' => ['floors','land_area','build_area']],
        'ruang-usaha' => ['label' => 'Ruang Usaha', 'icon' => '🏬', 'fields' => ['floors','land_area','build_area']],
    ];

    /**
     * Available property conditions.
     */
    public const CONDITIONS = [
        'baru'       => ['label' => 'Baru',       'icon' => '✨', 'color' => 'emerald'],
        'second'     => ['label' => 'Second',     'icon' => '🔄', 'color' => 'blue'],
        'aset-bank'  => ['label' => 'Aset Bank',  'icon' => '🏦', 'color' => 'purple'],
    ];

    protected $casts = [
        'price'          => 'decimal:2',
        'bedrooms'       => 'integer',
        'bathrooms'      => 'integer',
        'land_area'      => 'integer',
        'build_area'     => 'integer',
        'is_featured'    => 'boolean',
        'catalog_themes' => 'array',   // auto JSON encode/decode
        'previous_price'   => 'decimal:2',
        'price_dropped_at' => 'datetime',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($property) {
            if (empty($property->slug)) {
                $property->slug = Str::slug($property->title);
            }
        });
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The categories that belong to this property.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withTimestamps();
    }

    /**
     * The conditions that belong to this property.
     */
    public function conditions(): BelongsToMany
    {
        return $this->belongsToMany(Condition::class)
            ->withTimestamps();
    }

    /**
     * The photos for this property, ordered by sort_order.
     */
    public function photos(): HasMany
    {
        return $this->hasMany(PropertyPhoto::class)->orderBy('sort_order');
    }

    /**
     * Get formatted price attribute.
     */
    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    /* ─── Turun harga ─────────────────────────────────────────── */

    /**
     * Catat perubahan harga sebelum disimpan (atribut diisi, belum di-save).
     *
     * - Harga turun + $announce: simpan harga lama & waktu turun. Jika masih dalam
     *   masa tampil turun harga sebelumnya, harga awal yang lebih tinggi dipertahankan
     *   sehingga label menunjukkan total penurunan.
     * - Harga naik: catatan turun harga dihapus.
     * - $announce false (mis. koreksi salah ketik): tidak dicatat sebagai turun harga.
     */
    public function applyPriceChange(float $newPrice, bool $announce): void
    {
        $oldPrice = (float) $this->price;

        if ($newPrice > $oldPrice) {
            $this->clearPriceDrop();
            return;
        }

        if ($newPrice < $oldPrice && $announce) {
            $this->previous_price = $this->has_recent_price_drop
                ? max((float) $this->previous_price, $oldPrice)
                : $oldPrice;
            $this->price_dropped_at = now();
        }
    }

    /**
     * Tanda kemungkinan salah input, untuk filter "Perlu dicek" di admin.
     * Butuh relasi photos sudah di-load agar tidak memicu query per baris.
     *
     * @return string[] Daftar alasan; kosong jika tidak ada yang mencurigakan.
     */
    public function dataIssues(): array
    {
        $issues = [];
        $price = (float) $this->price;
        $listing = $this->listing_type ?? 'dijual';
        $isTotalPrice = ($this->price_type ?? 'total') === 'total';

        if ($listing === 'dijual' && $isTotalPrice && $this->property_type !== 'tanah' && $price < 300_000_000) {
            $issues[] = 'Harga jual di bawah Rp 300 juta';
        }

        if ($listing === 'disewa' && $this->rent_period === 'tahun' && $price > 1_000_000_000) {
            $issues[] = 'Harga sewa di atas Rp 1 miliar per tahun';
        }

        $title = strtolower($this->title);
        if ($listing === 'dijual' && str_contains($title, 'disewa')) {
            $issues[] = 'Judul "disewakan", tipe iklan "jual"';
        } elseif ($listing === 'disewa' && str_contains($title, 'dijual')) {
            $issues[] = 'Judul "dijual", tipe iklan "sewa"';
        }

        if ($this->relationLoaded('photos') && $this->photos->isEmpty()) {
            $issues[] = 'Belum ada foto';
        }

        return $issues;
    }

    public function clearPriceDrop(): void
    {
        $this->previous_price = null;
        $this->price_dropped_at = null;
    }

    /**
     * Properti yang harganya turun dalam PRICE_DROP_DAYS hari terakhir.
     */
    public function scopeRecentPriceDrop($query)
    {
        return $query->whereNotNull('price_dropped_at')
            ->where('price_dropped_at', '>=', now()->subDays(self::PRICE_DROP_DAYS))
            ->whereColumn('previous_price', '>', 'price');
    }

    /**
     * Urutan "terbaru": properti yang turun harga dianggap baru tayang pada tanggal turunnya.
     */
    public function scopeNewestFirst($query)
    {
        return $query->orderByRaw('COALESCE(price_dropped_at, created_at) DESC')
            ->orderByDesc('id');
    }

    public function getHasRecentPriceDropAttribute(): bool
    {
        return $this->price_dropped_at !== null
            && $this->previous_price !== null
            && (float) $this->previous_price > (float) $this->price
            && $this->price_dropped_at->gte(now()->subDays(self::PRICE_DROP_DAYS));
    }

    /**
     * Persentase penurunan harga (dibulatkan, minimal 1%).
     */
    public function getPriceDropPercentAttribute(): int
    {
        if (! $this->has_recent_price_drop) {
            return 0;
        }

        return max(1, (int) round((1 - (float) $this->price / (float) $this->previous_price) * 100));
    }

    public function getFormattedPreviousPriceAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->previous_price, 0, ',', '.');
    }

    /**
     * Format harga ringkas: 3.500.000.000 → "Rp 3,5 M", 850.000.000 → "Rp 850 Jt".
     */
    public static function shortPrice(float $price): string
    {
        if ($price >= 1_000_000_000) {
            $value = round($price / 1_000_000_000, 2);
            $suffix = 'M';
        } elseif ($price >= 1_000_000) {
            $value = round($price / 1_000_000, 1);
            $suffix = 'Jt';
        } else {
            return 'Rp ' . number_format($price, 0, ',', '.');
        }

        $formatted = rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');

        return "Rp {$formatted} {$suffix}";
    }

    /**
     * Get formatted land area attribute.
     */
    public function getFormattedLandAreaAttribute(): string
    {
        return number_format($this->land_area, 0, ',', '.') . ' m²';
    }

    /**
     * Get formatted build area attribute.
     */
    public function getFormattedBuildAreaAttribute(): string
    {
        return number_format($this->build_area, 0, ',', '.') . ' m²';
    }

    /**
     * Get the primary (cover) image URL.
     * Priority: first uploaded photo → legacy image_path → placeholder
     */
    /**
     * Foto utama versi kecil untuk kartu & daftar (fallback ke image_url jika belum ada foto).
     */
    public function getThumbUrlAttribute(): string
    {
        if ($this->relationLoaded('photos') && $this->photos->isNotEmpty()) {
            return $this->photos->first()->thumb_url;
        }

        return $this->image_url;
    }

    public function getImageUrlAttribute(): string
    {
        // Use first photo from multi-photo system if available
        if ($this->relationLoaded('photos') && $this->photos->isNotEmpty()) {
            return asset('images/properties/' . $this->photos->first()->file_path);
        }

        // Check the DB directly if relation not loaded
        $firstPhoto = $this->photos()->first();
        if ($firstPhoto) {
            return asset('images/properties/' . $firstPhoto->file_path);
        }

        // Generic placeholder
        return 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=600&q=80';
    }

    /**
     * Get the formatted location label (City, District).
     * Used for public display.
     */
    public function getLocationLabelAttribute(): string
    {
        $parts = [];
        if ($this->city) $parts[] = $this->city;
        if ($this->district) $parts[] = $this->district;
        
        return empty($parts) ? 'Lokasi tidak diketahui' : implode(', ', $parts);
    }

    /**
     * Get the full location with all details.
     * Used for admin dashboard display.
     */
    public function getFullLocationAttribute(): string
    {
        $parts = [];
        if ($this->street_name) $parts[] = $this->street_name;
        if ($this->complex_name) $parts[] = $this->complex_name;
        if ($this->district) $parts[] = $this->district;
        if ($this->city) $parts[] = $this->city;
        if ($this->province) $parts[] = $this->province;
        
        $parts = array_unique(array_filter($parts));
        
        return empty($parts) ? 'Lokasi tidak diisi' : implode(', ', $parts);
    }

    /**
     * Get WhatsApp share URL with pre-filled message.
     */
    public function getWhatsappUrlAttribute(): string
    {
        $phone = env('WHATSAPP_NUMBER', '6281234567890');
        $message = urlencode(
            "Halo, saya tertarik dengan properti dengan kode properti {$this->property_code}:\n" .
            "*{$this->title}*\n" .
            "Harga: {$this->formatted_price}\n" .
            "Lokasi: " . $this->location_label . "\n" .
            "Link: " . route('property.show', $this->slug)
        );
        
        return "https://wa.me/{$phone}?text={$message}";
    }

    /**
     * Scope a query to filter by category.
     */
    public function scopeByCategory($query, string $categorySlug)
    {
        return $query->whereHas('categories', function ($q) use ($categorySlug) {
            $q->where('slug', $categorySlug);
        });
    }

    /**
     * Scope a query to filter by condition.
     */
    public function scopeByCondition($query, string $conditionSlug)
    {
        return $query->where('property_condition', $conditionSlug);
    }

    /**
     * Scope a query to only include featured properties.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to search by keyword.
     */
    public function scopeSearch($query, string $keyword)
    {
        return $query->where(function ($q) use ($keyword) {
            $q->where('title', 'like', "%{$keyword}%")
              ->orWhere('description', 'like', "%{$keyword}%")
              ->orWhere('city', 'like', "%{$keyword}%")
              ->orWhere('district', 'like', "%{$keyword}%")
              ->orWhere('complex_name', 'like', "%{$keyword}%")
              ->orWhere('street_name', 'like', "%{$keyword}%");
        });
    }
}

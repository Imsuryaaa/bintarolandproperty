<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Article extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    /** Zona waktu admin & pembaca; database menyimpan dalam APP_TIMEZONE. */
    public const LOCAL_TIMEZONE = 'Asia/Jakarta';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'cover_image',
        'meta_title',
        'meta_description',
        'status',
        'published_at',
        'admin_id',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Proyek / area yang dibahas di artikel ini.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    /**
     * Artikel yang sudah terbit dan tanggal terbitnya sudah lewat.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at
            && $this->published_at->lte(now());
    }

    /**
     * Tanggal terbit dalam waktu lokal (WIB) untuk ditampilkan.
     */
    public function getPublishedAtLocalAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->published_at?->copy()->timezone(self::LOCAL_TIMEZONE);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover_image ? asset('images/articles/' . $this->cover_image) : null;
    }

    /**
     * Perkiraan waktu baca (200 kata per menit), minimal 1 menit.
     */
    public function getReadingMinutesAttribute(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body ?? '')) / 200));
    }

    /**
     * Ringkasan untuk kartu & meta: excerpt yang ditulis admin, atau potongan awal isi artikel.
     */
    public function getSummaryAttribute(): string
    {
        return $this->excerpt ?: Str::limit(static::plainText($this->body), 160);
    }

    public function getEffectiveMetaTitleAttribute(): string
    {
        return $this->meta_title ?: "{$this->title} | Bintaro Land Property";
    }

    public function getEffectiveMetaDescriptionAttribute(): string
    {
        return $this->meta_description ?: $this->summary;
    }

    /**
     * Teks polos dari isi HTML artikel (untuk ringkasan otomatis).
     */
    public static function plainText(?string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</h2>', '</h3>', '</li>'], ' ', $html ?? '')));

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}

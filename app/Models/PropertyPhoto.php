<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyPhoto extends Model
{
    protected $fillable = [
        'property_id',
        'file_path',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    /**
     * The property this photo belongs to.
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * Get the full public URL for this photo.
     */
    public function getUrlAttribute(): string
    {
        return asset('images/properties/' . $this->file_path);
    }

    /**
     * Versi kecil (lebar 640px, WebP) untuk kartu & daftar. Dibuat otomatis oleh
     * ThumbnailController saat pertama kali diminta.
     */
    public function getThumbUrlAttribute(): string
    {
        return asset('images/thumbs/' . static::thumbPath($this->file_path));
    }

    /**
     * "SP1148/abc.jpg" → "SP1148/abc.webp"
     */
    public static function thumbPath(string $filePath): string
    {
        return dirname($filePath) . '/' . pathinfo($filePath, PATHINFO_FILENAME) . '.webp';
    }
}

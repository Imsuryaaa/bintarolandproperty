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
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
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
     * Get the effective meta title (falls back to a generated one).
     */
    public function getEffectiveMetaTitle(): string
    {
        return $this->meta_title
            ?? "Jual Properti {$this->name} – Harga Terbaik | Bintaro Land Property";
    }

    /**
     * Get the effective meta description (falls back to a generated one).
     */
    public function getEffectiveMetaDescription(): string
    {
        return $this->meta_description
            ?? "Temukan pilihan properti terbaik di {$this->name}. Hubungi Bintaro Land Property untuk info harga, spesifikasi, dan promo eksklusif.";
    }
}

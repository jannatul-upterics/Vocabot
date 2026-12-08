<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageSection extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'page_sections';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'page_id',
        'central_website_id',
        'central_section_id',
        'section_name',
        'section_type',
        'sort_order',
        'is_visible',
        'status',
        'content',
        'settings',
        'featured_media_id',
        'source',
        'synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_id' => 'integer',
            'central_website_id' => 'integer',
            'central_section_id' => 'integer',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
            'status' => 'integer',
            'content' => 'array',
            'settings' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Keep legacy `status` and `is_visible` aligned on creation when only one is provided.
     */
    protected static function booted(): void
    {
        static::creating(function (PageSection $section): void {
            if (! array_key_exists('is_visible', $section->getAttributes())) {
                $section->is_visible = ((int) ($section->status ?? 1)) === 1;
            }
            if (! array_key_exists('status', $section->getAttributes())) {
                $section->status = $section->is_visible ? 1 : 0;
            }
        });
    }

    /**
     * Get the parent page.
     *
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /**
     * Get the featured media asset for this section.
     *
     * @return BelongsTo<MediaAsset, $this>
     */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'featured_media_id');
    }

    /**
     * Scope a query to visible sections.
     *
     * @param  Builder<PageSection>  $query
     * @return Builder<PageSection>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }
}

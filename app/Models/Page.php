<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pages';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'website_id',
        'central_website_id',
        'central_page_id',
        'title',
        'slug',
        'description',
        'content',
        'page_type',
        'template',
        'template_slug',
        'is_homepage',
        'status',
        'meta_title',
        'meta_description',
        'seo_title',
        'seo_description',
        'canonical_url',
        'robots',
        'og_title',
        'og_description',
        'og_image',
        'featured_media_id',
        'sections_data',
        'metadata',
        'sync_hash',
        'parent_id',
        'sort_order',
        'is_indexable',
        'source',
        'last_pushed_hash',
        'local_modified_at',
        'last_pushed_at',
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
            'website_id' => 'integer',
            'central_website_id' => 'integer',
            'central_page_id' => 'integer',
            'is_homepage' => 'boolean',
            'sections_data' => 'array',
            'metadata' => 'array',
            'sort_order' => 'integer',
            'is_indexable' => 'boolean',
            'local_modified_at' => 'datetime',
            'last_pushed_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Get the sections belonging to this page ordered by sort_order.
     *
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'page_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get only visible sections belonging to this page.
     *
     * @return HasMany<PageSection, $this>
     */
    public function visibleSections(): HasMany
    {
        return $this->sections()->where('is_visible', true);
    }

    /**
     * Get the legacy metadata relation for this page.
     *
     * @return HasOne<PageMetadata, $this>
     */
    public function metadata(): HasOne
    {
        return $this->hasOne(PageMetadata::class, 'page_id');
    }

    /**
     * Get the featured media asset for this page.
     *
     * @return BelongsTo<MediaAsset, $this>
     */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'featured_media_id');
    }

    /**
     * Determine whether this page is published (supports both string and integer status values).
     */
    public function isPublished(): bool
    {
        if (is_bool($this->status)) {
            return $this->status;
        }

        if (is_numeric($this->status)) {
            return (int) $this->status === 1;
        }

        return in_array(strtolower(trim((string) $this->status)), ['published', 'active', 'live', '1', 'true'], true);
    }

    /**
     * Scope a query to published pages for a specific central website.
     *
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    public function scopePublishedForWebsite(Builder $query, int $websiteId): Builder
    {
        return $query
            ->where('central_website_id', $websiteId)
            ->whereIn('status', ['published', 1, '1']);
    }
}

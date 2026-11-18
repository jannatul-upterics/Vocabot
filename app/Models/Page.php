<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pages';

    protected $fillable = [
        'website_id',
        'central_page_id',
        'title',
        'slug',
        'page_type',
        'is_homepage',
        'status',
        'content',
        'meta_title',
        'meta_description',
        'canonical_url',
        'og_image',
        'sections_data',
        'sync_hash',
        'parent_id',
        'template_slug',
        'sort_order',
        'is_indexable',
    ];

    protected function casts(): array
    {
        return [
            'website_id' => 'integer',
            'is_homepage' => 'boolean',
            'status' => 'integer',
            'sections_data' => 'array',
            'sort_order' => 'integer',
            'is_indexable' => 'boolean',
            'central_page_id' => 'integer',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'page_id')->orderBy('sort_order');
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(PageMetadata::class, 'page_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageMetadata extends Model
{
    use HasFactory;

    protected $table = 'metadata';

    protected $fillable = [
        'page_id',
        'central_metadata_id',
        'meta_title',
        'meta_description',
        'canonical_url',
        'robots',
        'og_image',
    ];

    protected function casts(): array
    {
        return [
            'central_metadata_id' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }
}

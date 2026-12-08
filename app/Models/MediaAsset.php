<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'media_assets';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'central_website_id',
        'central_media_id',
        'collection',
        'file_name',
        'original_name',
        'mime_type',
        'size',
        'remote_url',
        'remote_url_hash',
        'local_path',
        'checksum',
        'alt_text',
        'caption',
        'metadata',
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
            'central_website_id' => 'integer',
            'central_media_id' => 'integer',
            'size' => 'integer',
            'metadata' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Resolve the public URL for this media asset.
     */
    public function getPublicUrlAttribute(): string
    {
        $disk = (string) config('codebasehub.media_disk', 'public');

        if (! empty($this->local_path) && Storage::disk($disk)->exists($this->local_path)) {
            return Storage::disk($disk)->url($this->local_path);
        }

        return (string) $this->remote_url;
    }
}

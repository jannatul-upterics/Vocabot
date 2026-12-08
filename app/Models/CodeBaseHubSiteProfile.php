<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodeBaseHubSiteProfile extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'codebasehub_site_profiles';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'central_website_id',
        'name',
        'domain',
        'description',
        'status',
        'logo_url',
        'favicon_url',
        'contact_email',
        'contact_phone',
        'contact_address',
        'business_hours',
        'social_links',
        'seo_defaults',
        'public_config',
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
            'social_links' => 'array',
            'seo_defaults' => 'array',
            'public_config' => 'array',
            'synced_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeSetting extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'theme_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'central_website_id',
        'central_theme_id',
        'theme_name',
        'primary_color',
        'secondary_color',
        'background_color',
        'surface_color',
        'text_color',
        'heading_font',
        'body_font',
        'heading_styles',
        'button_config',
        'navbar_config',
        'layout_config',
        'background_image_url',
        'custom_css',
        'raw_config',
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
            'central_theme_id' => 'integer',
            'heading_styles' => 'array',
            'button_config' => 'array',
            'navbar_config' => 'array',
            'layout_config' => 'array',
            'raw_config' => 'array',
            'synced_at' => 'datetime',
        ];
    }
}

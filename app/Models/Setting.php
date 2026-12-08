<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'central_website_id',
        'central_setting_id',
        'key',
        'value',
        'type',
        'group',
        'visibility',
        'is_tenant_owned',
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
            'central_setting_id' => 'integer',
            'is_tenant_owned' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Scope a query to only include public settings.
     *
     * @param  Builder<Setting>  $query
     * @return Builder<Setting>
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('visibility', 'public');
    }

    /**
     * Cast the stored string value back to its declared setting type.
     */
    public function typedValue(): mixed
    {
        if ($this->value === null) {
            return null;
        }

        return match (strtolower((string) $this->type)) {
            'boolean', 'bool' => filter_var($this->value, FILTER_VALIDATE_BOOL),
            'integer', 'int' => (int) $this->value,
            'float', 'double', 'number' => (float) $this->value,
            'json', 'array' => json_decode((string) $this->value, true) ?? [],
            default => (string) $this->value,
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureFlag extends Model
{
    protected $fillable = [
        'project_id',
        'key',
        'description',
        'type',
        'is_critical',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'is_critical' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FlagRule::class, 'flag_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(FlagTarget::class, 'flag_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(FlagVariant::class, 'flag_id');
    }

    public function isString(): bool
    {
        return $this->type === 'STRING';
    }
}

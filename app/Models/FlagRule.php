<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlagRule extends Model
{
    protected $fillable = [
        'flag_id',
        'environment_id',
        'is_published',
        'enabled',
        'rollout_percentage',
        'salt',
        'default_value',
        'conditions',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'is_published' => 'boolean',
            'conditions' => 'array',
        ];
    }

    public function flag(): BelongsTo
    {
        return $this->belongsTo(FeatureFlag::class, 'flag_id');
    }

    public function environment(): BelongsTo
    {
        return $this->belongsTo(Environment::class);
    }
}

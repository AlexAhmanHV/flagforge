<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlagVariant extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'flag_id',
        'environment_id',
        'is_published',
        'value',
        'weight',
        'sort_order',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'weight' => 'integer',
            'sort_order' => 'integer',
            'created_at' => 'datetime',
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

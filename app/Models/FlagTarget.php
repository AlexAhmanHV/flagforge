<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class FlagTarget extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'flag_id',
        'environment_id',
        'is_published',
        'user_key',
        'value',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'boolean',
            'is_published' => 'boolean',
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

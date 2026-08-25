<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlagSegmentRule extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'flag_id',
        'environment_id',
        'is_published',
        'segment_id',
        'value',
        'string_value',
        'priority',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'boolean',
            'priority' => 'integer',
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

    public function segment(): BelongsTo
    {
        return $this->belongsTo(Segment::class);
    }
}

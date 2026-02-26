<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class EnvironmentRelease extends Model
{
    protected $fillable = ['environment_id', 'draft_version', 'published_version'];

    public function environment(): BelongsTo
    {
        return $this->belongsTo(Environment::class);
    }
}

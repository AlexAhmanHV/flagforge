<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Environment extends Model
{
    protected $fillable = ['project_id', 'key', 'name'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FlagRule::class);
    }

    public function release(): HasOne
    {
        return $this->hasOne(EnvironmentRelease::class);
    }

    public function publishRequests(): HasMany
    {
        return $this->hasMany(EnvironmentPublishRequest::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(EnvironmentReleaseSnapshot::class);
    }

    public function policy(): HasOne
    {
        return $this->hasOne(EnvironmentPolicy::class);
    }

    public function releaseEvents(): HasMany
    {
        return $this->hasMany(EnvironmentReleaseEvent::class);
    }
}

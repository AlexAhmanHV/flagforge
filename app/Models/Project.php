<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['name'];

    public function environments(): HasMany
    {
        return $this->hasMany(Environment::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function flags(): HasMany
    {
        return $this->hasMany(FeatureFlag::class);
    }

    public function segments(): HasMany
    {
        return $this->hasMany(Segment::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class);
    }

    public function environmentPolicies(): HasMany
    {
        return $this->hasMany(EnvironmentPolicy::class);
    }

    public function releaseEvents(): HasMany
    {
        return $this->hasMany(EnvironmentReleaseEvent::class);
    }

    public function webhookEndpoints(): HasMany
    {
        return $this->hasMany(WebhookEndpoint::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(ProjectInvitation::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnvironmentReleaseEvent extends Model
{
    protected $fillable = [
        'project_id',
        'environment_id',
        'publish_request_id',
        'snapshot_id',
        'actor_user_id',
        'event_type',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function environment(): BelongsTo
    {
        return $this->belongsTo(Environment::class);
    }

    public function publishRequest(): BelongsTo
    {
        return $this->belongsTo(EnvironmentPublishRequest::class, 'publish_request_id');
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(EnvironmentReleaseSnapshot::class, 'snapshot_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}

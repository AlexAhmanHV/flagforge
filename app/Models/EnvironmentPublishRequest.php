<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnvironmentPublishRequest extends Model
{
    protected $fillable = [
        'project_id',
        'environment_id',
        'requested_by_user_id',
        'reviewed_by_user_id',
        'published_by_user_id',
        'status',
        'required_approvals',
        'includes_critical_changes',
        'scheduled_for',
        'note',
        'reviewed_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'scheduled_for' => 'datetime',
            'published_at' => 'datetime',
            'required_approvals' => 'integer',
            'includes_critical_changes' => 'boolean',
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

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(EnvironmentPublishRequestApproval::class, 'publish_request_id');
    }
}

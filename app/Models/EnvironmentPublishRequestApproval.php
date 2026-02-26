<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class EnvironmentPublishRequestApproval extends Model
{
    protected $fillable = ['publish_request_id', 'approved_by_user_id'];

    public function publishRequest(): BelongsTo
    {
        return $this->belongsTo(EnvironmentPublishRequest::class, 'publish_request_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }
}

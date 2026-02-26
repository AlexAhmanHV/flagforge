<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnvironmentPolicy extends Model
{
    protected $fillable = [
        'project_id',
        'environment_id',
        'required_approvals',
        'require_two_person_for_critical',
        'require_break_glass',
    ];

    protected function casts(): array
    {
        return [
            'required_approvals' => 'integer',
            'require_two_person_for_critical' => 'boolean',
            'require_break_glass' => 'boolean',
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
}

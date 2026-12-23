<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditSessionLog extends Model
{
    use HasFactory;

    protected $table = 'audit_session_logs';

    protected $fillable = [
        'user_id',
        'session_uuid',
        'identifier',
        'current_step',
        'status',
        'ip_address',
        'user_agent',
        'metadata',
        'logged_in_at',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'logged_in_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppErrorLog extends Model
{
    protected $fillable = [
        'user_id',
        'app_name',
        'role',
        'platform',
        'app_version',
        'screen',
        'error_type',
        'error_message',
        'stack_trace',
        'context',
        'is_resolved',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'is_resolved' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id',
    'user_id',
    'ip_address',
    'user_agent',
    'payload',
    'refresh_token_hash',
    'revoked_at',
    'last_activity',
])]
class Session extends Model
{
    use HasFactory;

    protected $table = 'sessions';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'revoked_at' => 'datetime',
            'last_activity' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->last_activity < now()
            ->subMinutes(config('session.lifetime'))
            ->getTimestamp();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
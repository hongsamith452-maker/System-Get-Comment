<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveStream extends Model
{
    protected $fillable = [
        'video_id', 'url', 'title', 'status',
        'after_cursor', 'comments_fetched',
        'started_at', 'stopped_at', 'error_message',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'stopped_at' => 'datetime',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function comments(): HasMany
    {
        return $this->hasMany(LiveComment::class, 'stream_id');
    }
}

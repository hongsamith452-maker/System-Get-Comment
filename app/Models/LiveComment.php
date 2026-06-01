<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveComment extends Model
{
    protected $fillable = [
        'stream_id', 'facebook_comment_id', 'facebook_user_id',
        'from_name', 'message', 'video_id', 'source',
    ];

    public function stream(): BelongsTo
    {
        return $this->belongsTo(LiveStream::class);
    }
}

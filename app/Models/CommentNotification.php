<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentNotification extends Model
{
    public const CHANNEL_DATABASE = 'database';
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_MAIL = 'mail';

    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'comment_id',
        'user_id',
        'channel',
        'status',
        'read_at',
        'sent_at',
        'error',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeInApp($query)
    {
        return $query->where('channel', self::CHANNEL_DATABASE);
    }
}

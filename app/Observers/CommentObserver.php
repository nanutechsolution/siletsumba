<?php

namespace App\Observers;

use App\Models\Comment;
use App\Models\CommentNotification;
use App\Services\CommentNotificationService;
use Illuminate\Support\Facades\Log;

class CommentObserver
{
    public function __construct(private CommentNotificationService $notifications)
    {
    }

    public function created(Comment $comment): void
    {
        if ($comment->status !== 'pending') {
            return;
        }

        try {
            $this->notifications->notifyNewComment($comment);
        } catch (\Throwable $e) {
            Log::error('Observer notifikasi komentar gagal.', [
                'comment_id' => $comment->id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function updated(Comment $comment): void
    {
        // Setelah dimoderasi (disetujui/ditolak), tandai notifikasi in-app sudah dibaca.
        if (! $comment->wasChanged('status') || $comment->status === 'pending') {
            return;
        }

        try {
            CommentNotification::query()
                ->where('comment_id', $comment->id)
                ->where('channel', CommentNotification::CHANNEL_DATABASE)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        } catch (\Throwable $e) {
            Log::error('Gagal menandai notifikasi komentar sudah dibaca.', [
                'comment_id' => $comment->id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }
    }
}

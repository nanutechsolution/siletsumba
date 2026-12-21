<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\CommentNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentNotificationController extends Controller
{
    /**
     * Tandai semua notifikasi komentar pending milik user saat ini sebagai sudah dibaca.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isModerator(), 403);

        $pendingIds = Comment::query()->where('status', 'pending')->pluck('id');

        foreach ($pendingIds as $commentId) {
            CommentNotification::firstOrCreate(
                [
                    'comment_id' => $commentId,
                    'user_id' => $user->id,
                    'channel' => CommentNotification::CHANNEL_DATABASE,
                ],
                [
                    'status' => CommentNotification::STATUS_SENT,
                    'sent_at' => now(),
                ]
            );
        }

        CommentNotification::query()
            ->where('user_id', $user->id)
            ->where('channel', CommentNotification::CHANNEL_DATABASE)
            ->whereIn('comment_id', $pendingIds)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi komentar ditandai sudah dibaca.');
    }
}

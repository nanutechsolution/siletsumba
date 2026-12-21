<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\CommentNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['layouts.navigation', 'components.admin-layout', 'admin.comments.index'], function ($view) {
            $user = Auth::user();

            // Data moderasi hanya boleh tersedia untuk admin, editor, dan super-admin.
            if (! $user || ! $user->isModerator()) {
                $view->with([
                    'pendingComments' => 0,
                    'recentPendingComments' => collect(),
                    'readCommentNotificationIds' => [],
                    'unreadCommentNotifications' => 0,
                ]);

                return;
            }

            $pendingComments = Comment::query()->where('status', 'pending')->count();

            $recentPendingComments = Comment::query()
                ->select(['id', 'article_id', 'name', 'status', 'created_at'])
                ->with(['article:id,title,slug'])
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get();

            $recentIds = $recentPendingComments->pluck('id');

            $readCommentNotificationIds = CommentNotification::query()
                ->where('user_id', $user->id)
                ->where('channel', CommentNotification::CHANNEL_DATABASE)
                ->whereIn('comment_id', $recentIds)
                ->whereNotNull('read_at')
                ->pluck('comment_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $unreadCommentNotifications = Comment::query()
                ->where('status', 'pending')
                ->whereDoesntHave('notifications', function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->where('channel', CommentNotification::CHANNEL_DATABASE)
                        ->whereNotNull('read_at');
                })
                ->count();

            $view->with([
                'pendingComments' => $pendingComments,
                'recentPendingComments' => $recentPendingComments,
                'readCommentNotificationIds' => $readCommentNotificationIds,
                'unreadCommentNotifications' => $unreadCommentNotifications,
            ]);
        });
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\CommentNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    private const PER_PAGE = 10;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $focusId = $request->integer('focus') ?: null;
        $user = $request->user();
        $focusComment = null;

        // Membuka notifikasi (link ?focus=ID) menandai notifikasi komentar itu sudah dibaca.
        if ($focusId && $user && $user->isModerator()) {
            $focusComment = Comment::find($focusId);

            if ($focusComment && $focusComment->status === 'pending') {
                $notification = CommentNotification::firstOrCreate(
                    [
                        'comment_id' => $focusComment->id,
                        'user_id' => $user->id,
                        'channel' => CommentNotification::CHANNEL_DATABASE,
                    ],
                    [
                        'status' => CommentNotification::STATUS_SENT,
                        'sent_at' => now(),
                    ]
                );

                if (! $notification->read_at) {
                    $notification->forceFill(['read_at' => now()])->save();
                }
            }
        }

        $statusFilter = $request->query('status');
        if (! in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $statusFilter = null;
        }

        $sortFilter = $request->query('sort') === 'oldest' ? 'oldest' : 'latest';
        $searchFilter = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        // Bila komentar fokus belum ada di halaman pertama (dan tidak ada filter),
        // arahkan ke halaman yang memuat komentar tersebut agar highlight terlihat.
        if (
            $focusComment
            && ! $request->filled('page')
            && ! $statusFilter
            && $searchFilter === ''
            && $sortFilter === 'latest'
        ) {
            $newerCount = Comment::query()
                ->where(function ($query) use ($focusComment) {
                    $query->where('created_at', '>', $focusComment->created_at)
                        ->orWhere(function ($query) use ($focusComment) {
                            $query->where('created_at', $focusComment->created_at)
                                ->where('id', '>', $focusComment->id);
                        });
                })
                ->count();

            $focusPage = intdiv($newerCount, self::PER_PAGE) + 1;
            if ($focusPage > 1) {
                return redirect()->route('admin.comments.index', [
                    'focus' => $focusId,
                    'page' => $focusPage,
                ]);
            }
        }

        $statusCounts = Comment::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $stats = [
            'total' => (int) $statusCounts->sum(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        $query = Comment::query()->with(['article:id,title,slug']);

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        if ($searchFilter !== '') {
            $like = '%' . $searchFilter . '%';
            $query->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('body', 'like', $like)
                    ->orWhereHas('article', fn ($articleQuery) => $articleQuery->where('title', 'like', $like));
            });
        }

        if ($sortFilter === 'oldest') {
            $query->oldest('created_at')->orderBy('id');
        } else {
            $query->latest('created_at')->orderByDesc('id');
        }

        $comments = $query->paginate(self::PER_PAGE)->withQueryString();

        $filters = [
            'status' => $statusFilter,
            'q' => $searchFilter,
            'sort' => $sortFilter,
        ];

        return view('admin.comments.index', compact('comments', 'focusId', 'stats', 'filters'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Comment $comment): View
    {
        return view('admin.comments.edit', compact('comment'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Comment $comment): RedirectResponse
    {
        $validated = $request->validate([
            'body' => 'required|string',
        ]);

        $comment->update($validated);

        return redirect()->route('admin.comments.index')->with('success', 'Komentar berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()
            ->route('admin.comments.index', $this->preservedFilters($request))
            ->with('success', 'Komentar berhasil dihapus.');
    }

    /**
     * Approve the specified comment.
     */
    public function approve(Request $request, Comment $comment): RedirectResponse
    {
        $comment->status = 'approved';
        $comment->save();

        return redirect()
            ->route('admin.comments.index', $this->preservedFilters($request))
            ->with('success', 'Komentar berhasil disetujui.');
    }

    /**
     * Reject the specified comment.
     */
    public function reject(Request $request, Comment $comment): RedirectResponse
    {
        $comment->status = 'rejected';
        $comment->save();

        return redirect()
            ->route('admin.comments.index', $this->preservedFilters($request))
            ->with('success', 'Komentar berhasil ditolak.');
    }

    /**
     * Filter yang dipertahankan setelah aksi moderasi dari halaman index.
     *
     * @return array<string, string>
     */
    private function preservedFilters(Request $request): array
    {
        $status = $request->input('status');
        $sort = $request->input('sort') === 'oldest' ? 'oldest' : null;
        $search = mb_substr(trim((string) $request->input('q', '')), 0, 100);

        return array_filter([
            'status' => in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : null,
            'q' => $search !== '' ? $search : null,
            'sort' => $sort,
        ]);
    }
}

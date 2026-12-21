<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\AiGeneration;
use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait InteractsWithAiArticles
{
    protected function canManageAllArticles(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'editor', 'super-admin']) ?? false;
    }

    protected function accessibleArticlesQuery(): Builder
    {
        $query = Article::query()->with(['category', 'user']);

        if (!$this->canManageAllArticles()) {
            $query->where('user_id', auth()->id())->where('status', 'draft');
        }

        return $query->latest('updated_at');
    }

    protected function authorizeArticleAccess(Article $article): void
    {
        if ($this->canManageAllArticles()) {
            return;
        }

        $user = auth()->user();
        if ($user && $user->hasRole('writer') && $article->user_id === $user->id && $article->status === 'draft') {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke artikel ini.');
    }

    protected function authorizeGenerationAccess(AiGeneration $generation): void
    {
        if ($this->canManageAllArticles()) {
            return;
        }

        if ($generation->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke riwayat AI ini.');
        }
    }

    protected function findGenerationForUser(int $id, string $type): AiGeneration
    {
        $generation = AiGeneration::with('article')->findOrFail($id);
        $this->authorizeGenerationAccess($generation);

        if ($generation->type !== $type) {
            abort(404);
        }

        return $generation;
    }

    protected function uniqueArticleSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'berita';
        $slug = $base;
        $counter = 1;

        while (
            Article::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\InteractsWithAiArticles;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Models\Article;
use App\Services\AINewsroomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AIEditorController extends Controller
{
    use InteractsWithAiArticles;

    public function index(Request $request, AINewsroomService $service): View
    {
        $articles = $this->accessibleArticlesQuery()->get();
        $article = null;
        $generation = null;

        if ($request->filled('generation')) {
            $generation = $this->findGenerationForUser((int) $request->input('generation'), 'editor_assistant');
            if ($generation->article) {
                $article = $generation->article->load(['category', 'tags', 'user']);
            }
        }

        if (!$article && $request->filled('article')) {
            $article = Article::with(['category', 'tags', 'user'])
                ->where('slug', $request->string('article')->toString())
                ->firstOrFail();
            $this->authorizeArticleAccess($article);
        }

        if ($article) {
            $this->authorizeArticleAccess($article);
        }

        if ($generation && $article && $generation->article_id && $generation->article_id !== $article->id) {
            $generation = null;
        }

        return view('admin.ai.editor', [
            'articles' => $articles,
            'article' => $article,
            'generation' => $generation,
            'actions' => $service->editorActions(),
            'configured' => $service->isConfigured(),
        ]);
    }

    public function generate(Request $request, AINewsroomService $service): RedirectResponse
    {
        $actions = $service->editorActions();

        $validated = $request->validate([
            'article_slug' => 'required|string|exists:articles,slug',
            'action' => 'required|in:' . implode(',', array_keys($actions)),
            'instruction' => 'nullable|string|max:2000',
        ]);

        $article = Article::where('slug', $validated['article_slug'])->firstOrFail();
        $this->authorizeArticleAccess($article);

        try {
            $result = $service->assistEditor($article, $validated['action'], $validated['instruction'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $generation = AiGeneration::create([
            'user_id' => auth()->id(),
            'article_id' => $article->id,
            'type' => 'editor_assistant',
            'title' => 'Editor Assistant (' . $actions[$validated['action']]['label'] . ') — ' . $article->title,
            'input' => [
                'article_id' => $article->id,
                'article_slug' => $article->slug,
                'action' => $validated['action'],
                'instruction' => $validated['instruction'] ?? null,
                'original_title' => $article->title,
                'original_content' => $article->content,
            ],
            'output' => [
                'title' => $result['title'],
                'content' => $result['content'],
                'notes' => $result['notes'],
            ],
            'meta' => ['model' => $service->settings()['model']],
            'status' => 'generated',
        ]);

        return redirect()
            ->to(route('admin.ai.editor.index', ['article' => $article->slug, 'generation' => $generation->id]) . '#hasil')
            ->with('success', 'Usulan revisi AI siap ditinjau. Artikel asli belum diubah.');
    }

    public function apply(Request $request, AiGeneration $generation, AINewsroomService $service): RedirectResponse
    {
        $this->authorizeGenerationAccess($generation);

        if ($generation->type !== 'editor_assistant') {
            abort(404);
        }

        if ($generation->isApplied()) {
            return back()->with('error', 'Usulan AI ini sudah diterapkan ke artikel.');
        }

        $article = $generation->article;
        if (!$article) {
            abort(404, 'Artikel tidak ditemukan.');
        }
        $this->authorizeArticleAccess($article);

        $request->validate([
            'apply_title' => 'nullable|boolean',
        ]);

        $content = $service->sanitizeHtml((string) ($generation->output['content'] ?? ''));
        if (trim(strip_tags($content)) === '') {
            return back()->with('error', 'Konten usulan AI kosong dan tidak dapat diterapkan.');
        }

        $data = [
            'content' => $content,
            'excerpt' => Str::words(strip_tags($content), 25, '...'),
            'updated_by' => auth()->id(),
        ];

        if ($request->boolean('apply_title')) {
            $newTitle = trim((string) ($generation->output['title'] ?? ''));
            if ($newTitle !== '') {
                $data['title'] = Str::limit($newTitle, 250, '');
            }
        }

        $article->update($data);

        $generation->update([
            'status' => 'applied',
            'applied_at' => now(),
        ]);

        return redirect()
            ->route('admin.articles.edit', $article->slug)
            ->with('success', 'Perubahan AI berhasil diterapkan ke artikel.');
    }
}

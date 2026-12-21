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

class AISeoController extends Controller
{
    use InteractsWithAiArticles;

    public function index(Request $request): View
    {
        $articles = $this->accessibleArticlesQuery()->get();
        $generation = null;

        if ($request->filled('generation')) {
            $generation = $this->findGenerationForUser((int) $request->input('generation'), 'seo_assistant');
        }

        return view('admin.ai.seo', [
            'articles' => $articles,
            'generation' => $generation,
        ]);
    }

    public function generate(Request $request, AINewsroomService $service): RedirectResponse
    {
        $validated = $request->validate([
            'article_slug' => 'nullable|string|exists:articles,slug',
            'title' => 'nullable|required_without:article_slug|string|max:255',
            'content' => 'nullable|required_without:article_slug|string|max:30000',
            'focus_keyword' => 'nullable|string|max:100',
        ]);

        $article = null;

        if (!empty($validated['article_slug'])) {
            $article = Article::where('slug', $validated['article_slug'])->firstOrFail();
            $this->authorizeArticleAccess($article);
            $title = $article->title;
            $content = (string) $article->content;
        } else {
            $title = trim((string) ($validated['title'] ?? ''));
            $content = trim((string) ($validated['content'] ?? ''));
        }

        if (trim(strip_tags($content)) === '') {
            return back()->withInput()->withErrors(['content' => 'Isi berita tidak boleh kosong untuk dianalisis SEO.']);
        }

        try {
            $result = $service->seoAssist($title, $content, $validated['focus_keyword'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $generation = AiGeneration::create([
            'user_id' => auth()->id(),
            'article_id' => $article?->id,
            'type' => 'seo_assistant',
            'title' => 'SEO: ' . Str::limit($title, 120),
            'input' => [
                'article_id' => $article?->id,
                'article_slug' => $article?->slug,
                'title' => $title,
                'content' => Str::limit($content, 30000, ''),
                'focus_keyword' => $validated['focus_keyword'] ?? null,
            ],
            'output' => $result,
            'meta' => ['model' => $service->settings()['model']],
            'status' => 'generated',
        ]);

        return redirect()
            ->to(route('admin.ai.seo.index', ['generation' => $generation->id]) . '#hasil')
            ->with('success', 'Saran SEO AI berhasil dibuat. Tinjau sebelum diterapkan.');
    }

    public function apply(Request $request, AiGeneration $generation): RedirectResponse
    {
        $this->authorizeGenerationAccess($generation);

        if ($generation->type !== 'seo_assistant') {
            abort(404);
        }

        if ($generation->isApplied()) {
            return back()->with('error', 'Saran SEO ini sudah diterapkan ke artikel.');
        }

        $article = $generation->article;
        if (!$article) {
            abort(404, 'Artikel tidak ditemukan.');
        }
        $this->authorizeArticleAccess($article);

        $request->validate([
            'apply_title' => 'nullable|boolean',
            'apply_excerpt' => 'nullable|boolean',
            'apply_slug' => 'nullable|boolean',
        ]);

        $output = $generation->output ?? [];
        $data = ['updated_by' => auth()->id()];

        if ($request->boolean('apply_title')) {
            $newTitle = trim((string) ($output['meta_title'] ?? ''));
            if ($newTitle !== '') {
                $data['title'] = Str::limit($newTitle, 250, '');
            }
        }

        if ($request->boolean('apply_excerpt')) {
            $description = trim((string) ($output['meta_description'] ?? ''));
            if ($description !== '') {
                $data['excerpt'] = Str::limit($description, 250, '...');
            }
        }

        if ($request->boolean('apply_slug')) {
            $slugSource = trim((string) ($output['slug'] ?? ''));
            if ($slugSource !== '') {
                $data['slug'] = $this->uniqueArticleSlug($slugSource, $article->id);
            }
        }

        if (count($data) === 1) {
            return back()->with('error', 'Pilih minimal satu perubahan SEO untuk diterapkan.');
        }

        $article->update($data);

        $generation->update([
            'status' => 'applied',
            'applied_at' => now(),
        ]);

        return redirect()
            ->route('admin.articles.edit', $article->fresh()->slug)
            ->with('success', 'Perubahan SEO berhasil diterapkan ke artikel.');
    }
}

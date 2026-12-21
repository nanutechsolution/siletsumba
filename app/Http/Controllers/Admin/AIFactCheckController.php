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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AIFactCheckController extends Controller
{
    use InteractsWithAiArticles;

    public function index(Request $request): View
    {
        $articles = $this->accessibleArticlesQuery()->get();
        $generation = null;

        if ($request->filled('generation')) {
            $generation = $this->findGenerationForUser((int) $request->input('generation'), 'fact_check');
        }

        return view('admin.ai.fact-check', [
            'articles' => $articles,
            'generation' => $generation,
        ]);
    }

    public function generate(Request $request, AINewsroomService $service): RedirectResponse
    {
        $validated = $request->validate([
            'article_slug' => 'nullable|string|exists:articles,slug',
            'text' => 'nullable|string|max:20000',
            'focus' => 'nullable|string|max:1000',
        ]);

        $article = null;
        $title = null;

        if (!empty($validated['article_slug'])) {
            $article = Article::where('slug', $validated['article_slug'])->firstOrFail();
            $this->authorizeArticleAccess($article);
            $title = $article->title;
            $text = trim($validated['text'] ?? '');
            if ($text === '') {
                $text = strip_tags((string) $article->content);
            }
        } else {
            $text = trim($validated['text'] ?? '');
        }

        if ($text === '') {
            throw ValidationException::withMessages([
                'text' => 'Pilih artikel atau tempel teks yang akan diperiksa.',
            ]);
        }

        $focus = trim((string) ($validated['focus'] ?? ''));
        $textForAi = $text . ($focus !== '' ? "\n\nFokus pemeriksaan: {$focus}" : '');

        try {
            $result = $service->factCheck($textForAi, $title);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $generation = AiGeneration::create([
            'user_id' => auth()->id(),
            'article_id' => $article?->id,
            'type' => 'fact_check',
            'title' => 'Fact Check: ' . Str::limit($title ?: strip_tags($text), 80),
            'input' => [
                'article_id' => $article?->id,
                'article_slug' => $article?->slug,
                'text' => Str::limit($text, 20000, ''),
                'focus' => $focus,
            ],
            'output' => $result,
            'meta' => ['model' => $service->settings()['model']],
            'status' => 'generated',
        ]);

        return redirect()
            ->to(route('admin.ai.fact-check.index', ['generation' => $generation->id]) . '#hasil')
            ->with('success', 'Laporan pemeriksaan fakta AI sudah siap ditinjau.');
    }
}

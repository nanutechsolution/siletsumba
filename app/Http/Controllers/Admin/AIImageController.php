<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\InteractsWithAiArticles;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Models\Article;
use App\Services\AINewsroomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AIImageController extends Controller
{
    use InteractsWithAiArticles;

    public function index(Request $request, AINewsroomService $service): View
    {
        $articles = $this->accessibleArticlesQuery()->get();
        $generation = null;

        if ($request->filled('generation')) {
            $generation = $this->findGenerationForUser((int) $request->input('generation'), 'image_studio');
        }

        $recent = AiGeneration::query()
            ->forUser(auth()->user())
            ->where('type', 'image_studio')
            ->latest()
            ->take(6)
            ->get();

        return view('admin.ai.image', [
            'articles' => $articles,
            'generation' => $generation,
            'recent' => $recent,
            'configured' => $service->isConfigured(),
        ]);
    }

    public function generate(Request $request, AINewsroomService $service): RedirectResponse
    {
        $validated = $request->validate([
            'prompt' => 'required|string|min:3|max:2000',
            'size' => 'required|in:square,portrait,landscape',
        ]);

        try {
            $result = $service->generateImage($validated['prompt'], $validated['size']);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $generation = AiGeneration::create([
            'user_id' => auth()->id(),
            'type' => 'image_studio',
            'title' => Str::limit($validated['prompt'], 120),
            'prompt' => $validated['prompt'],
            'input' => [
                'prompt' => $validated['prompt'],
                'size' => $validated['size'],
            ],
            'output' => [
                'path' => $result['path'],
                'size' => $result['size'],
                'model' => $result['model'],
                'revised_prompt' => $result['revised_prompt'],
            ],
            'meta' => ['model' => $result['model']],
            'status' => 'generated',
        ]);

        return redirect()
            ->to(route('admin.ai.image.index', ['generation' => $generation->id]) . '#hasil')
            ->with('success', 'Gambar AI berhasil dibuat.');
    }

    public function attach(Request $request, AiGeneration $generation): RedirectResponse
    {
        $this->authorizeGenerationAccess($generation);

        if ($generation->type !== 'image_studio') {
            abort(404);
        }

        if ($generation->isApplied()) {
            return back()->with('error', 'Gambar AI ini sudah digunakan pada artikel.');
        }

        $validated = $request->validate([
            'article_slug' => 'required|string|exists:articles,slug',
        ]);

        $article = Article::where('slug', $validated['article_slug'])->firstOrFail();
        $this->authorizeArticleAccess($article);

        $path = (string) ($generation->output['path'] ?? '');
        if ($path === '' || !Storage::disk('public')->exists($path)) {
            return back()->with('error', 'File gambar AI tidak ditemukan di penyimpanan.');
        }

        $article->addMedia(Storage::disk('public')->path($path))
            ->usingFileName(basename($path))
            ->toMediaCollection('images');

        $generation->update([
            'status' => 'applied',
            'applied_at' => now(),
            'article_id' => $article->id,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article->slug)
            ->with('success', 'Gambar AI berhasil ditambahkan ke artikel.');
    }
}

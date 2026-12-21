<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\InteractsWithAiArticles;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Models\Article;
use App\Models\Category;
use App\Models\Prompt;
use App\Models\Tag;
use App\Services\AINewsroomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AIWriterController extends Controller
{
    use InteractsWithAiArticles;

    public function index(Request $request, AINewsroomService $service): View
    {
        $categories = Category::orderBy('name')->get();
        $prompts = Prompt::orderBy('name')->get();
        $generation = null;

        if ($request->filled('generation')) {
            $generation = $this->findGenerationForUser((int) $request->input('generation'), 'article_writer');
        }

        return view('admin.ai.writer', [
            'categories' => $categories,
            'prompts' => $prompts,
            'generation' => $generation,
            'aiConfig' => $service->settings(),
            'configured' => $service->isConfigured(),
        ]);
    }

    public function generate(Request $request, AINewsroomService $service): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'location_short' => 'nullable|string|max:255',
            'prompt_id' => 'nullable|exists:prompts,id',
            'tone' => 'nullable|string|max:50',
            'length' => 'nullable|in:pendek,sedang,panjang',
            'facts' => 'required|string|min:10|max:12000',
            'quotes' => 'nullable|string|max:8000',
            'instruction' => 'nullable|string|max:2000',
        ]);

        $category = !empty($validated['category_id']) ? Category::find($validated['category_id']) : null;
        $template = !empty($validated['prompt_id']) ? Prompt::find($validated['prompt_id']) : null;

        try {
            $result = $service->writeArticle([
                'title' => $validated['title'],
                'category' => $category?->name,
                'location' => $validated['location_short'] ?? null,
                'tone' => $validated['tone'] ?? null,
                'length' => $validated['length'] ?? 'sedang',
                'facts' => $validated['facts'],
                'quotes' => $validated['quotes'] ?? null,
                'instruction' => $validated['instruction'] ?? null,
            ], $template);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $generation = AiGeneration::create([
            'user_id' => auth()->id(),
            'type' => 'article_writer',
            'title' => $result['title'],
            'prompt' => $template?->prompt_template,
            'input' => [
                'title' => $validated['title'],
                'category_id' => $category?->id,
                'category_name' => $category?->name,
                'location_short' => $validated['location_short'] ?? null,
                'prompt_id' => $template?->id,
                'prompt_name' => $template?->name,
                'tone' => $validated['tone'] ?? null,
                'length' => $validated['length'] ?? 'sedang',
                'facts' => $validated['facts'],
                'quotes' => $validated['quotes'] ?? null,
                'instruction' => $validated['instruction'] ?? null,
            ],
            'output' => $result,
            'meta' => ['model' => $service->settings()['model']],
            'status' => 'generated',
        ]);

        return redirect()
            ->to(route('admin.ai.writer.index', ['generation' => $generation->id]) . '#hasil')
            ->with('success', 'Draf berita dari AI berhasil dibuat. Tinjau hasilnya sebelum disimpan sebagai draft.');
    }

    public function saveDraft(Request $request, AINewsroomService $service): RedirectResponse
    {
        $validated = $request->validate([
            'generation_id' => 'required|integer|exists:ai_generations,id',
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'location_short' => 'nullable|string|max:255',
            'tags' => 'nullable|string|max:600',
            'excerpt' => 'nullable|string|max:500',
        ]);

        $generation = AiGeneration::findOrFail($validated['generation_id']);
        $this->authorizeGenerationAccess($generation);

        if ($generation->type !== 'article_writer') {
            abort(404);
        }

        if ($generation->isApplied()) {
            return back()->with('error', 'Hasil AI ini sudah disimpan sebagai draft.');
        }

        $content = $service->sanitizeHtml((string) ($generation->output['content'] ?? ''));
        if (trim(strip_tags($content)) === '') {
            return back()->withInput()->with('error', 'Konten hasil AI kosong dan tidak dapat disimpan.');
        }

        $excerpt = trim(strip_tags((string) ($validated['excerpt'] ?? '')));
        if ($excerpt === '') {
            $excerpt = Str::words(strip_tags($content), 25, '...');
        }

        $article = Article::create([
            'title' => $validated['title'],
            'slug' => $this->uniqueArticleSlug($validated['title']),
            'content' => $content,
            'excerpt' => Str::limit($excerpt, 250, '...'),
            'category_id' => $validated['category_id'],
            'location_short' => $validated['location_short'] ?? null,
            'status' => 'draft',
            'scheduled_at' => null,
            'is_breaking' => false,
            'user_id' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        $tags = collect(explode(',', (string) ($validated['tags'] ?? '')))
            ->map(fn ($tag) => trim($tag))
            ->filter(fn ($tag) => $tag !== '' && mb_strlen($tag) <= 40)
            ->unique(fn ($tag) => mb_strtolower($tag))
            ->map(function ($tag) {
                $slug = Str::slug($tag) ?: Str::lower($tag);

                return Tag::firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $tag]
                )->id;
            })
            ->values()
            ->all();

        if ($tags !== []) {
            $article->tags()->sync($tags);
            \Illuminate\Support\Facades\Cache::forget(\App\Http\Controllers\SitemapController::CACHE_KEY);
        }

        $generation->update([
            'status' => 'applied',
            'applied_at' => now(),
            'article_id' => $article->id,
            'title' => $article->title,
        ]);

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Berita "' . $article->title . '" tersimpan sebagai draft di Manajemen Berita.');
    }
}

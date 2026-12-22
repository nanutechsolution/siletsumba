<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Rules\RequiredHtmlContent;
use App\Rules\SafeRasterImage;
use App\Services\FonnteService;
use App\Services\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AdminArticleController extends Controller
{
    private const IMAGE_MIMES = 'jpeg,png,jpg,gif,webp';

    private const IMAGE_MIMETYPES = 'image/jpeg,image/png,image/gif,image/webp';

    public function preview($slug)
    {
        $article = Article::where('slug', $slug)->firstOrFail();

        Gate::authorize('preview', $article);

        // Artikel yang sudah terbit diakses lewat halaman publik.
        if ($article->status === 'published') {
            abort(403, 'Artikel ini sudah dipublikasikan.');
        }

        $popular = Article::where('status', 'published')
            ->orderBy('views', 'desc')
            ->take(5)
            ->get();
        $latest = Article::where('status', 'published')
            ->latest()
            ->take(5)
            ->get();
        $related = Article::where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->where('status', 'published')
            ->latest()
            ->take(1)
            ->get();

        return view('articles.show', compact('article', 'popular', 'latest', 'related'));
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Article::class);

        $user = auth()->user();
        $isAdminOrEditor = $user->hasAnyRole(['admin', 'editor', 'super-admin']);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,published,scheduled'],
            'category' => ['nullable', 'integer'],
            'sort' => ['nullable', 'in:latest,oldest,views,title'],
            'breaking' => ['nullable', 'boolean'],
        ]);

        // Semua peran memakai sumber data yang sama; writer dibatasi ke artikel miliknya.
        $baseQuery = Article::query();
        if (! $isAdminOrEditor) {
            $baseQuery->where('user_id', $user->id);
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->where('status', 'published')->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
            'scheduled' => (clone $baseQuery)->where('status', 'scheduled')->count(),
            'breaking' => (clone $baseQuery)->where('is_breaking', true)->count(),
            'views' => (int) (clone $baseQuery)->sum('views'),
        ];

        $query = (clone $baseQuery)->with(['category', 'user', 'media']);

        if (! empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(function ($builder) use ($term) {
                $like = '%' . $term . '%';
                $builder->where('title', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('location_short', 'like', $like);
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

        if (! empty($filters['breaking'])) {
            $query->where('is_breaking', true);
        }

        match ($filters['sort'] ?? 'latest') {
            'oldest' => $query->oldest(),
            'views' => $query->orderByDesc('views')->latest(),
            'title' => $query->orderBy('title'),
            default => $query->latest(),
        };

        $articles = $query->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('admin.articles.index', compact('articles', 'categories', 'stats', 'filters'));
    }

    public function create()
    {
        Gate::authorize('create', Article::class);

        $categories = Category::all();
        $tags = Tag::all();

        return view('admin.articles.create', compact('categories', 'tags'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Article::class);

        $validated = $request->validate([
            'title' => 'required|max:255',
            'content' => ['required', new RequiredHtmlContent()],
            'category_id' => 'required|exists:categories,id',
            'image' => [
                'required',
                'file',
                'image',
                'mimes:' . self::IMAGE_MIMES,
                'mimetypes:' . self::IMAGE_MIMETYPES,
                'extensions:' . self::IMAGE_MIMES,
                'max:7120',
                new SafeRasterImage(),
            ],
            'tags' => 'required|array',
            'tags.*' => 'string',
            'is_breaking' => 'nullable|boolean',
            'location_short' => 'required|string|max:255',
            'status' => 'required|in:draft,published,scheduled',
            'scheduled_at' => 'nullable|date',
        ]);

        $user = $request->user();
        $canPublish = $user->can('publish', Article::class);

        // Writer hanya boleh menyimpan draft miliknya; tidak boleh menerbitkan
        // atau menandai breaking news.
        if (! $canPublish && ($validated['status'] !== 'draft' || $request->boolean('is_breaking'))) {
            abort(403, 'Penulis hanya dapat menyimpan artikel sebagai draft.');
        }

        $sanitizer = app(HtmlSanitizer::class);
        $content = $sanitizer->sanitize($validated['content']);
        if (trim(strip_tags($content)) === '') {
            return back()->withInput()->withErrors(['content' => 'Konten artikel tidak boleh kosong.']);
        }

        $validated['content'] = $content;
        $validated['user_id'] = $user->id;
        $validated['is_breaking'] = $canPublish ? $request->boolean('is_breaking', false) : false;
        $validated['status'] = $canPublish ? $validated['status'] : 'draft';

        // Slug unik (termasuk terhadap artikel yang sudah di-soft delete).
        $validated['slug'] = Article::uniqueSlug($validated['title']);

        // Excerpt auto
        $validated['excerpt'] = Str::words(strip_tags($content), 25, '...');

        // Handle status & scheduled_at
        if ($validated['status'] === 'published') {
            // Langsung terbit
            $validated['scheduled_at'] = now();
        } elseif ($validated['status'] === 'scheduled') {
            if (! $request->filled('scheduled_at')) {
                return back()->withInput()->withErrors(['scheduled_at' => 'Tanggal terbit wajib diisi untuk jadwal publikasi.']);
            }
            $validated['scheduled_at'] = \Carbon\Carbon::parse($request->input('scheduled_at'));
        } else {
            // Draft: biarkan null
            $validated['scheduled_at'] = null;
            $validated['status'] = 'draft';
        }

        // Simpan artikel
        unset($validated['image']);
        $article = Article::create($validated);

        // Sinkronisasi tags
        $tags = collect($validated['tags'] ?? [])->map(function ($tag) {
            if (is_numeric($tag)) {
                return (int) $tag; // tag lama
            }
            $slug = Str::slug($tag);
            $newTag = Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $tag]
            );

            return $newTag->id;
        })->toArray();
        $article->tags()->sync($tags);
        \Illuminate\Support\Facades\Cache::forget(\App\Http\Controllers\SitemapController::CACHE_KEY);

        // Upload image
        if ($request->hasFile('image')) {
            $article->addMediaFromRequest('image')
                ->withResponsiveImages()
                ->toMediaCollection('images');
        }

        // Notifikasi jika writer
        if ($user->hasRole('writer')) {
            $adminPhone = config('services.fonnte.admin_phone');
            if (filled($adminPhone)) {
                $msg = "📢 *Notifikasi Berita Baru*\n"
                    . "━━━━━━━━━━━━━━━━━━━━━━\n"
                    . "✍️ Penulis : *{$article->user->name}*\n"
                    . "📰 Judul   : *{$article->title}*\n"
                    . "📅 Tanggal : " . now()->format('d-m-Y H:i') . "\n"
                    . "━━━━━━━━━━━━━━━━━━━━━━\n"
                    . "📌 Status : *" . strtoupper($article->status) . "*\n\n"
                    . "📲 Silakan cek & review di dashboard admin:\n"
                    . url('/admin/articles/');

                try {
                    FonnteService::send($adminPhone, $msg);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return redirect()->route('admin.articles.index')->with('success', 'Berita berhasil ditambahkan!');
    }

    public function edit(Article $article)
    {
        Gate::authorize('update', $article);

        $categories = Category::all();
        $article->load('images');
        $tags = Tag::all();

        return view('admin.articles.edit', compact('article', 'categories', 'tags'));
    }

    public function update(Request $request, Article $article)
    {
        Gate::authorize('update', $article);

        $validated = $request->validate([
            'title' => 'required|max:255',
            'content' => ['required', new RequiredHtmlContent()],
            'category_id' => 'required|exists:categories,id',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'exists:media,id',
            'is_breaking' => 'nullable|boolean',
            'location_short' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published,scheduled',
            'scheduled_at' => 'nullable|date',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'new_images.*' => [
                'nullable',
                'file',
                'image',
                'mimes:' . self::IMAGE_MIMES,
                'mimetypes:' . self::IMAGE_MIMETYPES,
                'extensions:' . self::IMAGE_MIMES,
                'max:7120',
                new SafeRasterImage(),
            ],
        ]);

        $user = $request->user();
        $canPublish = $user->can('publish', $article);

        // Writer tidak boleh mengubah status terbit maupun breaking news.
        if (! $canPublish && ($validated['status'] !== 'draft' || $request->boolean('is_breaking'))) {
            abort(403, 'Penulis hanya dapat menyimpan artikel sebagai draft.');
        }

        $sanitizer = app(HtmlSanitizer::class);
        $content = $sanitizer->sanitize($validated['content']);
        if (trim(strip_tags($content)) === '') {
            return back()->withInput()->withErrors(['content' => 'Konten artikel tidak boleh kosong.']);
        }

        // Handle status & scheduled_at
        if ($canPublish) {
            if ($validated['status'] === 'published') {
                if ($article->status !== 'published') {
                    $validated['scheduled_at'] = now();
                } else {
                    $validated['scheduled_at'] = $article->scheduled_at;
                }
            } elseif ($validated['status'] === 'scheduled') {
                if (! $request->filled('scheduled_at')) {
                    return back()->withInput()->withErrors(['scheduled_at' => 'Tanggal terbit wajib diisi untuk jadwal publikasi.']);
                }
                $validated['scheduled_at'] = \Carbon\Carbon::parse($request->input('scheduled_at'));
            } else {
                $validated['scheduled_at'] = null;
                $validated['status'] = 'draft';
            }
        } else {
            $validated['status'] = 'draft';
            $validated['scheduled_at'] = null;
        }

        // Update artikel
        $data = [
            'title' => $validated['title'],
            'status' => $validated['status'],
            'scheduled_at' => $validated['scheduled_at'],
            'content' => $content,
            'excerpt' => Str::words(strip_tags($content), 25, '...'),
            'location_short' => $validated['location_short'] ?? null,
            'category_id' => $validated['category_id'],
            'is_breaking' => $canPublish ? $request->boolean('is_breaking') : false,
        ];

        // Perbarui slug hanya jika judul berubah, dan pastikan tetap unik.
        if ($validated['title'] !== $article->title) {
            $data['slug'] = Article::uniqueSlug($validated['title'], $article->id);
        }

        // Catat siapa yang publish
        if ($canPublish && $validated['status'] === 'published') {
            $data['published_by'] = $user->id;
        }
        $data['updated_by'] = $user->id;
        $article->update($data);

        // Sinkronisasi tags
        $tags = collect($validated['tags'] ?? [])->map(function ($tag) {
            if (is_numeric($tag)) {
                return (int) $tag;
            }
            $slug = Str::slug($tag);
            $newTag = Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $tag]
            );

            return $newTag->id;
        })->toArray();
        $article->tags()->sync($tags);
        \Illuminate\Support\Facades\Cache::forget(\App\Http\Controllers\SitemapController::CACHE_KEY);

        // Hapus gambar lama
        if (! empty($validated['delete_images'])) {
            foreach ($validated['delete_images'] as $id) {
                $media = $article->media()->find($id);
                if ($media) {
                    $media->delete();
                }
            }
        }

        // Upload gambar baru
        if ($request->hasFile('new_images')) {
            foreach ($request->file('new_images') as $image) {
                $article->addMedia($image)
                    ->withResponsiveImages()
                    ->toMediaCollection('images');
            }
        }

        return redirect()->route('admin.articles.index')->with('success', 'Berita berhasil diperbarui!');
    }

    public function destroy(Article $article)
    {
        Gate::authorize('delete', $article);

        $article->clearMediaCollection('images');

        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', 'Berita berhasil dihapus!');
    }

    public function massDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('massDelete', Article::class);

        $request->validate([
            'selected_articles' => 'required|array',
            'selected_articles.*' => 'string|exists:articles,slug',
        ]);

        $deletedCount = 0;

        DB::transaction(function () use ($request, &$deletedCount) {
            foreach ($request->input('selected_articles') as $slug) {
                $article = Article::where('slug', $slug)->first();
                if (! $article) {
                    continue;
                }

                // Hapus media terkait
                $article->clearMediaCollection('images');

                $article->delete();
                $deletedCount++;
            }
        });

        return redirect()->route('admin.articles.index')->with('success', "$deletedCount berita berhasil dihapus.");
    }

    public function unpublish(Article $article)
    {
        Gate::authorize('unpublish', $article);

        $article->update([
            'status' => 'draft',
            'scheduled_at' => null,
        ]);

        return redirect()->route('admin.articles.index')
            ->with('success', 'Artikel berhasil dikembalikan ke draft.');
    }
}

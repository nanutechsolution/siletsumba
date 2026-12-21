<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Rules\RequiredHtmlContent;
use App\Services\FonnteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminArticleController extends Controller
{
    public function preview($slug)
    {
        $article = Article::where('slug', $slug)->firstOrFail();

        // Cek status, hanya boleh preview draft/scheduled
        if (!in_array($article->status, ['draft', 'scheduled'])) {
            abort(403, 'Artikel ini sudah dipublikasikan.');
        }

        // Cek role: penulis artikel, admin, atau editor
        if (
            auth()->id() !== $article->user_id &&
            !auth()->user()->hasRole(['admin', 'editor', 'super-admin'])
        ) {
            abort(403, 'Anda tidak punya akses untuk preview artikel ini.');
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
        return view('articles.show', compact('article', 'popular', 'latest','related'));
    }
    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdminOrEditor = $user->hasRole(roles: ['admin', 'editor', 'super-admin']);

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
        $categories = Category::all();
        $tags = Tag::all();
        return view('admin.articles.create', compact('categories', 'tags'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|max:255',
            'content' => ['required', new RequiredHtmlContent()],
            'category_id' => 'required|exists:categories,id',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:5120',
            'tags' => 'required|array',
            'tags.*' => 'string',
            'is_breaking' => 'nullable|boolean',
            'location_short' => 'required|string|max:255',
            'status' => 'required|in:draft,published,scheduled',
            'scheduled_at' => 'nullable|date',
        ]);
        // Tambahan data default
        $validated['user_id'] = auth()->id();
        $validated['is_breaking'] = $request->boolean('is_breaking', false);

        // Slug unik
        $slug = Str::slug($validated['title']);
        $count = Article::where('slug', 'like', "{$slug}%")->count();
        $validated['slug'] = $count ? "{$slug}-{$count}" : $slug;

        // Excerpt auto
        $validated['excerpt'] = Str::words(strip_tags($validated['content']), 25, '...');

        // Handle status & scheduled_at
        if ($validated['status'] === 'published') {
            // Langsung terbit
            $validated['scheduled_at'] = now();
        } elseif ($validated['status'] === 'scheduled') {
            if (!$request->filled('scheduled_at')) {
                return back()->withErrors(['scheduled_at' => 'Tanggal terbit wajib diisi untuk jadwal publikasi.']);
            }
            $validated['scheduled_at'] = \Carbon\Carbon::parse($request->input('scheduled_at'));
        } else {
            // Draft → biarkan null
            $validated['scheduled_at'] = null;
            $validated['status'] = 'draft';

        }

        // Simpan artikel
        $imageFile = $validated['image'];
        unset($validated['image']);
        $article = Article::create($validated);

        // Sinkronisasi tags
        $tags = collect($validated['tags'] ?? [])->map(function ($tag) {
            if (is_numeric($tag)) {
                return (int) $tag; // tag lama
            } else {
                $slug = Str::slug($tag);
                $newTag = \App\Models\Tag::firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $tag]
                );
                return $newTag->id;
            }
        })->toArray();
        $article->tags()->sync($tags);

        // Upload image
        if ($request->hasFile('image')) {
            $article->addMediaFromRequest('image')
                ->withResponsiveImages()
                ->toMediaCollection('images');
        }

        // Notifikasi jika writer
        if (auth()->user()->hasRole('writer')) {
            $adminPhone = config('services.fonnte.admin_phone');
            $msg = "📢 *Notifikasi Berita Baru*\n"
                . "───────────────────────\n"
                . "✍️ Penulis : *{$article->user->name}*\n"
                . "📰 Judul   : *{$article->title}*\n"
                . "📅 Tanggal : " . now()->format('d-m-Y H:i') . "\n"
                . "───────────────────────\n"
                . "⚠️ Status : *" . strtoupper($article->status) . "*\n\n"
                . "👉 Silakan cek & review di dashboard admin:\n"
                . url("/admin/articles/");

            FonnteService::send($adminPhone, $msg);
        }

        return redirect()->route('admin.articles.index')->with('success', 'Berita berhasil ditambahkan!');
    }

    public function edit(Article $article)
    {
        $user = auth()->user();

        // Admin & Editor boleh edit semua
        if ($user->hasRole(['admin', 'editor', 'super-admin'])) {
            // lanjut
        } else {
            // Writer hanya bisa edit artikelnya sendiri & status masih draft
            if ($user->id !== $article->user_id || $article->status !== 'draft') {
                abort(403, 'Anda tidak punya akses untuk mengedit artikel ini.');
            }
        }

        $categories = Category::all();
        $article->load('images');
        $tags = Tag::all();

        return view('admin.articles.edit', compact('article', 'categories', 'tags'));
    }

    public function update(Request $request, Article $article)
    {
        $validated = $request->validate([
            'title' => 'required|max:255',
            'content' => ['required', new RequiredHtmlContent()],
            'category_id' => 'required|exists:categories,id',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'exists:media,id',
            'is_breaking' => 'nullable|boolean',
            'lokasi_short' => 'nullable|string|max:255',
            'location_short' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published,scheduled',
            'scheduled_at' => 'nullable|date',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'new_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:5048',
        ]);

        // Handle status & scheduled_at
        if ($validated['status'] === 'published') {
            if ($article->status !== 'published') {
                $validated['scheduled_at'] = now();
            } else {
                $validated['scheduled_at'] = $article->scheduled_at;
            }
        } elseif ($validated['status'] === 'scheduled') {
            if (!$request->filled('scheduled_at')) {
                return back()->withErrors(['scheduled_at' => 'Tanggal terbit wajib diisi untuk jadwal publikasi.']);
            }
            $validated['scheduled_at'] = \Carbon\Carbon::parse($request->input('scheduled_at'));
        } else {
            $validated['scheduled_at'] = null;
            $validated['status'] = 'draft';
        }

        // Update artikel
        $data = [
            'title' => $validated['title'],
            'status' => $validated['status'],
            'scheduled_at' => $validated['scheduled_at'],
            'content' => $validated['content'],
            'excerpt' => Str::words(strip_tags($validated['content']), 25, '...'),
            'lokasi_short' => $validated['lokasi_short'] ?? null,
            'location_short' => $validated['location_short'] ?? null,
            'category_id' => $validated['category_id'],
            'slug' => Str::slug($validated['title']),
            'is_breaking' => $request->has('is_breaking') ? $validated['is_breaking'] : false,

        ];
        // Catat siapa yang publish
        if ($validated['status'] === 'published' && auth()->user()->hasRole(['admin', 'editor', 'super-admin'])) {
            $data['published_by'] = auth()->id();
        }
        $data['updated_by'] = auth()->id();
        $article->update($data);
        // Sinkronisasi tags
        $tags = collect($validated['tags'] ?? [])->map(function ($tag) {
            if (is_numeric($tag)) {
                return (int) $tag;
            } else {
                $slug = Str::slug($tag);
                $newTag = \App\Models\Tag::firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $tag]
                );
                return $newTag->id;
            }
        })->toArray();
        $article->tags()->sync($tags);

        // Hapus gambar lama
        if (!empty($validated['delete_images'])) {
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
        $user = auth()->user();

        // Hanya admin/editor boleh hapus semua artikel
        // Penulis hanya boleh hapus artikel sendiri
        if ($user->hasRole('writer') && $article->user_id !== $user->id) {
            return redirect()->route('admin.articles.index')
                ->with('error', 'Anda tidak memiliki izin untuk menghapus artikel ini.');
        }
        $article->clearMediaCollection('images');

        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', 'Berita berhasil dihapus!');
    }

    public function massDestroy(Request $request): RedirectResponse
    {
        $request->validate([
            'selected_articles' => 'required|array',
            'selected_articles.*' => 'string|exists:articles,slug',
        ]);

        $user = auth()->user();

        // Cek role, hanya admin dan editor yang boleh
        if (!$user->hasAnyRole(['admin', 'editor', 'super-admin'])) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus artikel.');
        }

        $deletedCount = 0;

        DB::transaction(function () use ($request, &$deletedCount) {
            foreach ($request->input('selected_articles') as $slug) {
                $article = Article::where('slug', $slug)->first();
                if (!$article)
                    continue;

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
        $user = auth()->user();

        if (!$user->hasRole(['admin', 'editor'])) {
            abort(403, 'Anda tidak punya izin untuk unpublish artikel ini.');
        }

        $article->update([
            'status' => 'draft',
            'scheduled_at' => null,
        ]);

        return redirect()->route('admin.articles.index')
            ->with('success', 'Artikel berhasil dikembalikan ke draft.');
    }

}

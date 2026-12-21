<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\CommentNotification;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['admin', 'editor', 'super-admin', 'writer'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    Queue::fake();

    $this->admin = User::factory()->create(['name' => 'Admin Indeks Komentar']);
    $this->admin->assignRole('admin');

    $author = User::factory()->create();
    $author->assignRole('writer');

    $category = Category::create(['name' => 'Sumba Tengah', 'slug' => 'sumba-tengah-index-' . uniqid()]);

    $this->article = Article::create([
        'title' => 'Berita Utama Sumba',
        'slug' => 'berita-utama-sumba-' . uniqid(),
        'content' => '<p>Isi berita utama.</p>',
        'excerpt' => 'Ringkasan berita utama.',
        'category_id' => $category->id,
        'status' => 'published',
        'location_short' => 'Waibakul',
        'is_breaking' => false,
        'user_id' => $author->id,
    ]);

    $this->secondArticle = Article::create([
        'title' => 'Artikel Kedua Sumba',
        'slug' => 'artikel-kedua-sumba-' . uniqid(),
        'content' => '<p>Isi artikel kedua.</p>',
        'excerpt' => 'Ringkasan artikel kedua.',
        'category_id' => $category->id,
        'status' => 'published',
        'location_short' => 'Waikabubak',
        'is_breaking' => false,
        'user_id' => $author->id,
    ]);
});

function createIndexComment(Article $article, array $attributes = []): Comment
{
    return Comment::create(array_merge([
        'article_id' => $article->id,
        'name' => 'Pembaca',
        'email' => 'pembaca@example.test',
        'body' => 'Komentar pembaca.',
        'status' => 'pending',
    ], $attributes));
}

test('halaman moderasi menampilkan ringkasan status dan memfilter berdasarkan status', function () {
    createIndexComment($this->article, ['name' => 'Budi Menunggu', 'body' => 'Isi komentar menunggu tampil']);
    createIndexComment($this->article, ['name' => 'Sari Disetujui', 'body' => 'Isi komentar disetujui tampil', 'status' => 'approved']);
    createIndexComment($this->article, ['name' => 'Dedi Ditolak', 'body' => 'Isi komentar ditolak tampil', 'status' => 'rejected']);

    $all = $this->actingAs($this->admin)->get(route('admin.comments.index'))->assertOk();
    $all->assertSee('Total Komentar')
        ->assertSee('Menunggu')
        ->assertSee('Disetujui')
        ->assertSee('Ditolak')
        ->assertSee('Cari nama, email, isi komentar, atau judul artikel...')
        ->assertSee('Isi komentar menunggu tampil')
        ->assertSee('Isi komentar disetujui tampil')
        ->assertSee('Isi komentar ditolak tampil');
    expect($all->viewData('comments')->total())->toBe(3);
    expect($all->viewData('stats'))->toMatchArray([
        'total' => 3,
        'pending' => 1,
        'approved' => 1,
        'rejected' => 1,
    ]);

    $pending = $this->actingAs($this->admin)->get(route('admin.comments.index', ['status' => 'pending']))->assertOk();
    $pending->assertSee('Status: Menunggu')
        ->assertSee('Isi komentar menunggu tampil')
        ->assertDontSee('Isi komentar disetujui tampil')
        ->assertDontSee('Isi komentar ditolak tampil');
    expect($pending->viewData('comments')->total())->toBe(1);
});

test('pencarian mencakup nama email isi komentar dan judul artikel', function () {
    createIndexComment($this->article, [
        'name' => 'Yohanes Petani',
        'email' => 'yohanes.petani@example.test',
        'body' => 'Sumur bor di Waikabubak sangat membantu warga.',
    ]);
    createIndexComment($this->secondArticle, [
        'name' => 'Maria Guru',
        'email' => 'maria.guru@example.test',
        'body' => 'Terima kasih atas liputan pendidikan ini.',
    ]);

    $byName = $this->actingAs($this->admin)->get(route('admin.comments.index', ['q' => 'Yohanes']))->assertOk();
    expect($byName->viewData('comments')->pluck('name')->all())->toBe(['Yohanes Petani']);

    $byEmail = $this->actingAs($this->admin)->get(route('admin.comments.index', ['q' => 'maria.guru@example.test']))->assertOk();
    expect($byEmail->viewData('comments')->pluck('name')->all())->toBe(['Maria Guru']);

    $byBody = $this->actingAs($this->admin)->get(route('admin.comments.index', ['q' => 'Sumur bor']))->assertOk();
    expect($byBody->viewData('comments')->pluck('name')->all())->toBe(['Yohanes Petani']);

    $byArticle = $this->actingAs($this->admin)->get(route('admin.comments.index', ['q' => 'Artikel Kedua Sumba']))->assertOk();
    expect($byArticle->viewData('comments')->pluck('name')->all())->toBe(['Maria Guru']);

    $empty = $this->actingAs($this->admin)->get(route('admin.comments.index', ['q' => 'tidak-ada-yang-cocok-xyz']))->assertOk();
    expect($empty->viewData('comments')->total())->toBe(0);
    $empty->assertSee('Tidak ada komentar yang cocok')->assertSee('Reset filter');
});

test('pengurutan terbaru dan terlama berjalan sesuai pilihan', function () {
    $first = createIndexComment($this->article, ['name' => 'Komentar Pertama', 'status' => 'approved']);
    $second = createIndexComment($this->article, ['name' => 'Komentar Kedua', 'status' => 'approved']);

    $latest = $this->actingAs($this->admin)->get(route('admin.comments.index'))->assertOk();
    expect($latest->viewData('comments')->first()->id)->toBe($second->id);

    $oldest = $this->actingAs($this->admin)->get(route('admin.comments.index', ['sort' => 'oldest']))->assertOk();
    $oldest->assertSee('Urutan: Terlama');
    expect($oldest->viewData('comments')->first()->id)->toBe($first->id);
});

test('membuka notifikasi komentar lama mengarah ke halaman yang memuat komentar dan menandai dibaca', function () {
    $target = createIndexComment($this->article, ['name' => 'Komentar Lama', 'body' => 'Target fokus halaman dua']);

    foreach (range(1, 11) as $index) {
        createIndexComment($this->article, [
            'name' => 'Komentar Baru ' . $index,
            'body' => 'Komentar baru nomor ' . $index,
            'status' => 'approved',
        ]);
    }

    $this->actingAs($this->admin)
        ->get(route('admin.comments.index', ['focus' => $target->id]))
        ->assertRedirect(route('admin.comments.index', ['focus' => $target->id, 'page' => 2]));

    $this->actingAs($this->admin)
        ->get(route('admin.comments.index', ['focus' => $target->id, 'page' => 2]))
        ->assertOk()
        ->assertSee('Dibuka dari notifikasi')
        ->assertSee('data-comment-id="' . $target->id . '"', false);

    $notification = CommentNotification::query()
        ->where('comment_id', $target->id)
        ->where('user_id', $this->admin->id)
        ->where('channel', CommentNotification::CHANNEL_DATABASE)
        ->firstOrFail();

    expect($notification->read_at)->not->toBeNull();
});

test('aksi moderasi mempertahankan filter pencarian dan urutan', function () {
    $comment = createIndexComment($this->article, ['name' => 'Budi Filter', 'body' => 'Komentar untuk uji filter']);
    createIndexComment($this->article, ['name' => 'Budi Lain', 'body' => 'Komentar lain untuk uji filter']);

    $filters = ['status' => 'pending', 'q' => 'Budi', 'sort' => 'oldest'];

    $this->actingAs($this->admin)
        ->post(route('admin.comments.approve', $comment->id), $filters)
        ->assertRedirect(route('admin.comments.index', $filters))
        ->assertSessionHas('success', 'Komentar berhasil disetujui.');

    expect($comment->fresh()->status)->toBe('approved');
});

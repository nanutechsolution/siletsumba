<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('comment:127.0.0.1');

    $user = User::factory()->create();
    $category = Category::create(['name' => 'Sumba Barat', 'slug' => 'sumba-barat']);
    $this->article = Article::create([
        'title' => 'Berita Uji Komentar',
        'slug' => 'berita-uji-komentar-' . uniqid(),
        'content' => '<p>Isi berita.</p>',
        'excerpt' => 'Ringkasan.',
        'category_id' => $category->id,
        'status' => 'published',
        'location_short' => 'Waikabubak',
        'is_breaking' => false,
        'user_id' => $user->id,
    ]);
});

function postPublicComment($test, array $overrides = [])
{
    return $test->from(route('articles.show', $test->article->slug))->post(route('comments.store'), array_merge([
        'article_id' => $test->article->id,
        'name' => 'Yohanes',
        'email' => 'yohanes@example.test',
        'body' => 'Saya seorang petani di Waikabubak, berita ini sangat membantu.',
    ], $overrides));
}

test('komentar spam berisi tautan tidak disimpan ke database', function () {
    postPublicComment($this, ['body' => 'Kunjungi https://promo-spam.example.com sekarang juga!'])
        ->assertSessionHas('error');

    expect(Comment::count())->toBe(0);
    $this->assertDatabaseCount('comments', 0);
});

test('komentar spam dengan kata kunci promosi tidak disimpan ke database', function () {
    $samples = [
        'Ayo dapatkan harga promo di toko kami hari ini.',
        'Jasa SEO murah untuk website Anda.',
        'Silakan buy now sebelum kehabisan.',
        'Cek website redesign kami di halaman profil.',
        'Klik link di bio untuk info lengkap.',
    ];

    foreach ($samples as $body) {
        RateLimiter::clear('comment:127.0.0.1');
        postPublicComment($this, ['body' => $body])->assertSessionHas('error');
    }

    expect(Comment::count())->toBe(0);
});

test('tautan atau domain pada nama komentar dianggap spam dan tidak disimpan', function () {
    postPublicComment($this, ['name' => 'Promo www.judol.example.com'])
        ->assertSessionHas('error');

    RateLimiter::clear('comment:127.0.0.1');

    postPublicComment($this, ['body' => 'Info lengkap ada di situs contoh.xyz/info'])
        ->assertSessionHas('error');

    expect(Comment::count())->toBe(0);
});

test('komentar wajar yang memuat kata mengandung seo tetap tersimpan sebagai pending', function () {
    postPublicComment($this, [
        'body' => 'Saya seorang petani di Waikabubak, terima kasih atas beritanya.',
    ])->assertSessionHas('success');

    expect(Comment::count())->toBe(1);
    $comment = Comment::firstOrFail();
    expect($comment->status)->toBe('pending')
        ->and($comment->body)->toContain('seorang petani');
    $this->assertDatabaseHas('comments', [
        'article_id' => $this->article->id,
        'status' => 'pending',
    ]);
});

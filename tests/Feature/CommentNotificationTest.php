<?php

use App\Jobs\SendCommentNotification;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\CommentNotification;
use App\Models\User;
use App\Services\CommentNotificationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['admin', 'editor', 'super-admin', 'writer'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    RateLimiter::clear('comment:127.0.0.1');

    config([
        'services.fonnte.token' => null,
        'services.fonnte.admin_phone' => null,
        'mail.default' => 'log',
        'queue.default' => 'sync',
    ]);

    $author = User::factory()->create();
    $author->assignRole('writer');

    $category = Category::create(['name' => 'Sumba Barat', 'slug' => 'sumba-barat']);

    $this->article = Article::create([
        'title' => 'Berita Uji Notifikasi Komentar',
        'slug' => 'berita-uji-notifikasi-' . uniqid(),
        'content' => '<p>Isi berita.</p>',
        'excerpt' => 'Ringkasan.',
        'category_id' => $category->id,
        'status' => 'published',
        'location_short' => 'Waikabubak',
        'is_breaking' => false,
        'user_id' => $author->id,
    ]);
});

function commentNotificationUser(string $role, array $overrides = []): User
{
    $user = User::factory()->create($overrides);
    $user->assignRole($role);

    return $user;
}

function postCommentNotificationRequest($test, array $overrides = [])
{
    return $test->from(route('articles.show', $test->article->slug))->post(route('comments.store'), array_merge([
        'article_id' => $test->article->id,
        'name' => 'Yohanes',
        'email' => 'yohanes@example.test',
        'body' => 'Saya seorang petani di Waikabubak, berita ini sangat membantu.',
    ], $overrides));
}

test('komentar valid membuat notifikasi in-app untuk admin editor dan super-admin', function () {
    Queue::fake();

    $admin = commentNotificationUser('admin');
    $editor = commentNotificationUser('editor');
    $superAdmin = commentNotificationUser('super-admin');
    $writer = commentNotificationUser('writer');

    postCommentNotificationRequest($this)->assertSessionHas('success');

    $comment = Comment::firstOrFail();
    expect($comment->status)->toBe('pending');

    foreach ([$admin, $editor, $superAdmin] as $recipient) {
        $this->assertDatabaseHas('comment_notifications', [
            'comment_id' => $comment->id,
            'user_id' => $recipient->id,
            'channel' => CommentNotification::CHANNEL_DATABASE,
            'status' => CommentNotification::STATUS_SENT,
        ]);
    }

    $this->assertDatabaseMissing('comment_notifications', [
        'comment_id' => $comment->id,
        'user_id' => $writer->id,
    ]);
    expect(CommentNotification::where('channel', CommentNotification::CHANNEL_DATABASE)->count())->toBe(3);

    // Admin & editor dapat melihat notifikasi dari halaman admin.
    $this->actingAs($admin)->get(route('admin.articles.index'))
        ->assertOk()
        ->assertSee('Notifikasi Komentar')
        ->assertSee('data-pending-count="1"', false)
        ->assertSee('data-unread-count="1"', false)
        ->assertSee('Yohanes')
        ->assertSee($this->article->title)
        ->assertSee('Pending');

    $this->actingAs($editor)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Notifikasi Komentar')
        ->assertSee('data-pending-count="1"', false);
});

test('komentar spam dan komentar ditolak tidak menghasilkan notifikasi', function () {
    Queue::fake();
    config(['services.fonnte.token' => 'token-rahasia-uji']);

    commentNotificationUser('admin', ['phone' => '081234567890']);

    postCommentNotificationRequest($this, [
        'body' => 'Kunjungi https://promo.example.com dan klik link promo sekarang.',
    ])->assertSessionHas('error');

    expect(Comment::count())->toBe(0);
    $this->assertDatabaseCount('comment_notifications', 0);
    Queue::assertNothingPushed();

    $rejected = Comment::create([
        'article_id' => $this->article->id,
        'name' => 'Ditolak',
        'email' => 'ditolak@example.test',
        'body' => 'Komentar yang langsung ditolak.',
        'status' => 'rejected',
    ]);

    expect($rejected->status)->toBe('rejected');
    $this->assertDatabaseCount('comment_notifications', 0);
    Queue::assertNothingPushed();
});

test('badge pending berubah setelah moderasi dan notifikasi ditandai dibaca', function () {
    Queue::fake();

    $admin = commentNotificationUser('admin');

    postCommentNotificationRequest($this)->assertSessionHas('success');
    $comment = Comment::firstOrFail();

    $notification = CommentNotification::query()
        ->where('user_id', $admin->id)
        ->where('channel', CommentNotification::CHANNEL_DATABASE)
        ->firstOrFail();

    expect($notification->read_at)->toBeNull();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-pending-count="1"', false)
        ->assertSee('data-unread-count="1"', false)
        ->assertSee('Baru');

    // Membuka notifikasi dari link moderasi menandai item sudah dibaca.
    $this->actingAs($admin)->get(route('admin.comments.index', ['focus' => $comment->id]))
        ->assertOk();

    expect($notification->fresh()->read_at)->not->toBeNull();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-pending-count="1"', false)
        ->assertSee('data-unread-count="0"', false);

    // Moderasi menyetujui komentar membuat badge pending kembali 0.
    $this->actingAs($admin)->post(route('admin.comments.approve', $comment->id))
        ->assertRedirect(route('admin.comments.index'));

    expect($comment->fresh()->status)->toBe('approved');

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-pending-count="0"', false)
        ->assertSee('data-unread-count="0"', false);
});

test('moderator dapat menandai semua notifikasi komentar sudah dibaca', function () {
    Queue::fake();

    $admin = commentNotificationUser('admin');

    postCommentNotificationRequest($this)->assertSessionHas('success');
    postCommentNotificationRequest($this)->assertSessionHas('success');
    expect(Comment::where('status', 'pending')->count())->toBe(2);

    $this->actingAs($admin)->post(route('admin.comment-notifications.read-all'))
        ->assertRedirect();

    expect(
        CommentNotification::query()
            ->where('user_id', $admin->id)
            ->where('channel', CommentNotification::CHANNEL_DATABASE)
            ->whereNull('read_at')
            ->count()
    )->toBe(0);

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-pending-count="2"', false)
        ->assertSee('data-unread-count="0"', false);
});

test('writer tidak menerima dan tidak dapat mengakses notifikasi redaksi', function () {
    Queue::fake();
    config(['services.fonnte.token' => 'token-rahasia-uji']);

    commentNotificationUser('admin', ['phone' => '081234567890']);
    $writer = commentNotificationUser('writer', ['phone' => '081299998888']);

    postCommentNotificationRequest($this)->assertSessionHas('success');
    $comment = Comment::firstOrFail();

    expect(CommentNotification::where('user_id', $writer->id)->count())->toBe(0);

    $jobs = Queue::pushed(SendCommentNotification::class);
    expect($jobs->contains(fn ($job) => $job->userId === $writer->id))->toBeFalse();

    $this->actingAs($writer)->get(route('admin.comments.index'))->assertForbidden();
    $this->actingAs($writer)->get(route('admin.comments.index', ['focus' => $comment->id]))->assertForbidden();
    $this->actingAs($writer)->post(route('admin.comment-notifications.read-all'))->assertForbidden();

    $this->actingAs($writer)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('Notifikasi Komentar')
        ->assertDontSee('data-comment-notifications', false);

    expect(CommentNotification::where('user_id', $writer->id)->count())->toBe(0);
});

test('notifikasi whatsapp eksternal masuk queue hanya untuk moderator dengan nomor valid', function () {
    Queue::fake();
    config([
        'services.fonnte.token' => 'token-rahasia-uji',
        'services.fonnte.admin_phone' => null,
    ]);

    $admin = commentNotificationUser('admin', ['phone' => '081234567890']);
    $editor = commentNotificationUser('editor', ['phone' => '628111111111']);
    $invalidEditor = commentNotificationUser('editor', ['phone' => '12345']);
    $writer = commentNotificationUser('writer', ['phone' => '081377776666']);

    postCommentNotificationRequest($this)->assertSessionHas('success');
    $comment = Comment::firstOrFail();

    $jobs = Queue::pushed(SendCommentNotification::class);
    expect($jobs)->toHaveCount(2);
    expect($jobs->pluck('userId')->sort()->values()->all())
        ->toBe(collect([$admin->id, $editor->id])->sort()->values()->all());
    expect($jobs->every(fn ($job) => $job->channel === 'whatsapp' && $job->queue === 'notifications'))->toBeTrue();

    Queue::assertPushedOn('notifications', SendCommentNotification::class, function ($job) use ($comment, $admin) {
        return $job->commentId === $comment->id
            && $job->userId === $admin->id
            && $job->channel === 'whatsapp';
    });

    expect(
        CommentNotification::where('comment_id', $comment->id)
            ->where('channel', CommentNotification::CHANNEL_WHATSAPP)
            ->pluck('user_id')
            ->sort()
            ->values()
            ->all()
    )->toBe(collect([$admin->id, $editor->id])->sort()->values()->all());

    expect(CommentNotification::where('channel', CommentNotification::CHANNEL_MAIL)->count())->toBe(0);
    expect(CommentNotification::where('user_id', $writer->id)->count())->toBe(0);
    expect(CommentNotification::where('user_id', $invalidEditor->id)->where('channel', CommentNotification::CHANNEL_WHATSAPP)->count())->toBe(0);
});

test('fallback HP_ADMIN hanya dikirim ke admin tanpa nomor dan tidak ganda', function () {
    Queue::fake();
    config([
        'services.fonnte.token' => 'token-rahasia-uji',
        'services.fonnte.admin_phone' => '081299990000',
    ]);

    $admin = commentNotificationUser('admin');
    commentNotificationUser('editor');

    postCommentNotificationRequest($this)->assertSessionHas('success');
    $comment = Comment::firstOrFail();

    $rows = CommentNotification::where('comment_id', $comment->id)
        ->where('channel', CommentNotification::CHANNEL_WHATSAPP)
        ->get();

    expect($rows)->toHaveCount(1);
    expect($rows->first()->user_id)->toBe($admin->id);
    expect(Queue::pushed(SendCommentNotification::class))->toHaveCount(1);
});

test('notifikasi email hanya diantrekan saat mailer dikonfigurasi', function () {
    Queue::fake();
    config(['mail.default' => 'log']);

    $admin = commentNotificationUser('admin');

    postCommentNotificationRequest($this)->assertSessionHas('success');

    expect(CommentNotification::where('channel', CommentNotification::CHANNEL_MAIL)->count())->toBe(0);
    expect(Queue::pushed(SendCommentNotification::class))->toHaveCount(0);

    config(['mail.default' => 'smtp']);

    postCommentNotificationRequest($this)->assertSessionHas('success');
    $secondComment = Comment::latest('id')->firstOrFail();

    expect(
        CommentNotification::where('comment_id', $secondComment->id)
            ->where('channel', CommentNotification::CHANNEL_MAIL)
            ->count()
    )->toBe(1);

    Queue::assertPushedOn('notifications', SendCommentNotification::class, function ($job) use ($secondComment, $admin) {
        return $job->commentId === $secondComment->id
            && $job->userId === $admin->id
            && $job->channel === 'mail';
    });
});

test('kegagalan pengiriman eksternal tidak membuat komentar gagal disimpan', function () {
    config([
        'queue.default' => 'sync',
        'services.fonnte.token' => 'token-rahasia-sekali',
        'services.fonnte.admin_phone' => null,
        'mail.default' => 'log',
    ]);

    $admin = commentNotificationUser('admin', ['phone' => '081234567890']);

    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'Token tidak valid'], 200),
    ]);

    postCommentNotificationRequest($this)->assertSessionHas('success');

    expect(Comment::count())->toBe(1);
    $comment = Comment::firstOrFail();
    expect($comment->status)->toBe('pending');

    $delivery = CommentNotification::where('comment_id', $comment->id)
        ->where('channel', CommentNotification::CHANNEL_WHATSAPP)
        ->firstOrFail();

    expect($delivery->status)->toBe(CommentNotification::STATUS_FAILED);
    expect($delivery->error)->toContain('Fonnte gagal mengirim');
    expect($delivery->error)->not->toContain('token-rahasia-sekali');

    expect(
        CommentNotification::where('comment_id', $comment->id)
            ->where('channel', CommentNotification::CHANNEL_DATABASE)
            ->where('user_id', $admin->id)
            ->exists()
    )->toBeTrue();
});

test('notifikasi eksternal tidak dikirim ganda dan tidak memuat isi komentar lengkap', function () {
    Queue::fake();
    config([
        'services.fonnte.token' => 'token-rahasia-uji',
        'services.fonnte.admin_phone' => null,
        'mail.default' => 'log',
    ]);

    $admin = commentNotificationUser('admin', ['phone' => '081234567890']);
    $article = $this->article;

    postCommentNotificationRequest($this)->assertSessionHas('success');
    $comment = Comment::firstOrFail();

    // Trigger notifikasi kedua kali untuk komentar yang sama tidak boleh menambah job/baris.
    app(CommentNotificationService::class)->notifyNewComment($comment);

    expect(Queue::pushed(SendCommentNotification::class))->toHaveCount(1);
    expect(
        CommentNotification::where('comment_id', $comment->id)
            ->where('channel', CommentNotification::CHANNEL_WHATSAPP)
            ->count()
    )->toBe(1);

    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => true], 200),
    ]);

    $job = new SendCommentNotification(
        $comment->id,
        $admin->id,
        CommentNotification::CHANNEL_WHATSAPP
    );
    $service = app(CommentNotificationService::class);

    $job->handle($service);
    $job->handle($service); // job terulang harus dilewati

    Http::assertSentCount(1);
    Http::assertSent(function ($request) use ($comment, $article) {
        $data = $request->data();
        $message = (string) ($data['message'] ?? '');

        return $request->url() === 'https://api.fonnte.com/send'
            && ($data['target'] ?? null) === '6281234567890'
            && str_contains($message, 'Yohanes')
            && str_contains($message, $article->title)
            && str_contains($message, 'focus=' . $comment->id)
            && ! str_contains($message, $comment->body);
    });

    expect(
        CommentNotification::where('comment_id', $comment->id)
            ->where('channel', CommentNotification::CHANNEL_WHATSAPP)
            ->value('status')
    )->toBe(CommentNotification::STATUS_SENT);
});

test('job melewati komentar yang sudah ditolak sebelum diproses', function () {
    Queue::fake();
    config([
        'services.fonnte.token' => 'token-rahasia-uji',
        'services.fonnte.admin_phone' => null,
        'mail.default' => 'log',
    ]);

    $admin = commentNotificationUser('admin', ['phone' => '081234567890']);

    postCommentNotificationRequest($this)->assertSessionHas('success');
    $comment = Comment::firstOrFail();

    $comment->update(['status' => 'rejected']);

    Http::fake();

    $job = new SendCommentNotification(
        $comment->id,
        $admin->id,
        CommentNotification::CHANNEL_WHATSAPP
    );
    $job->handle(app(CommentNotificationService::class));

    Http::assertNothingSent();

    expect(
        CommentNotification::where('comment_id', $comment->id)
            ->where('channel', CommentNotification::CHANNEL_WHATSAPP)
            ->value('status')
    )->toBe(CommentNotification::STATUS_SKIPPED);
});

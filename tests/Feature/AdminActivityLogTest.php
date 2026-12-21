<?php

use App\Livewire\UserEdit;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['admin', 'editor', 'super-admin', 'writer'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    Queue::fake();

    $this->admin = User::factory()->create(['name' => 'Admin Audit']);
    $this->admin->assignRole('admin');

    $this->editor = User::factory()->create(['name' => 'Editor Audit']);
    $this->editor->assignRole('editor');

    $this->writer = User::factory()->create(['name' => 'Penulis Audit']);
    $this->writer->assignRole('writer');

    $this->category = Category::create(['name' => 'Sumba Barat', 'slug' => 'sumba-barat-audit-' . uniqid()]);
});

function makeAuditArticle(Category $category, array $attributes = []): Article
{
    return Article::create(array_merge([
        'title' => 'Berita Audit Awal',
        'slug' => 'berita-audit-' . uniqid(),
        'content' => '<p>Isi berita audit.</p>',
        'excerpt' => 'Ringkasan berita audit.',
        'category_id' => $category->id,
        'status' => 'draft',
        'location_short' => 'Waibakul',
        'is_breaking' => false,
        'user_id' => auth()->id() ?? User::query()->value('id'),
    ], $attributes));
}

test('halaman log aktivitas hanya dapat diakses admin dan super-admin', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('Log Aktivitas')
        ->assertSee('Total Aktivitas');

    $this->actingAs($this->writer)
        ->get(route('admin.activity.index'))
        ->assertForbidden();

    $this->actingAs($this->editor)
        ->get(route('admin.activity.index'))
        ->assertForbidden();
});

test('perubahan artikel tercatat di log aktivitas beserta pelaku dan detail perubahan', function () {
    Activity::query()->delete();

    $this->actingAs($this->admin);

    $article = makeAuditArticle($this->category, ['title' => 'Berita Awal']);
    $article->update(['title' => 'Berita Diperbarui', 'status' => 'published']);

    $activities = Activity::query()->where('log_name', 'article')->orderBy('id')->get();

    expect($activities)->toHaveCount(2);
    expect($activities[0]->event)->toBe('created');
    expect($activities[0]->causer_id)->toBe($this->admin->id);
    expect($activities[0]->subject_id)->toBe($article->id);
    expect($activities[1]->event)->toBe('updated');
    expect($activities[1]->attribute_changes->get('attributes'))->toMatchArray([
        'title' => 'Berita Diperbarui',
        'status' => 'published',
    ]);
    expect($activities[1]->attribute_changes->get('old'))->toMatchArray([
        'title' => 'Berita Awal',
        'status' => 'draft',
    ]);

    $page = $this->actingAs($this->admin)->get(route('admin.activity.index'))->assertOk();
    $page->assertSee('Mengubah Berita')
        ->assertSee('Berita Diperbarui')
        ->assertSee('Berita Awal')
        ->assertSee('Diterbitkan')
        ->assertSee('Admin Audit');

    expect($page->viewData('stats'))->toMatchArray([
        'total' => 2,
        'today' => 2,
        'week' => 2,
    ]);
});

test('filter event jenis data pencarian dan tanggal memfilter log aktivitas', function () {
    Activity::query()->delete();

    $this->actingAs($this->admin);

    $article = makeAuditArticle($this->category, ['title' => 'Festival Pasola Sumba']);
    $article->update(['status' => 'published']);

    Category::create(['name' => 'Budaya Sumba', 'slug' => 'budaya-sumba-' . uniqid()]);

    $updated = $this->get(route('admin.activity.index', ['event' => 'updated']))->assertOk();
    expect($updated->viewData('activities')->total())->toBe(1);
    $updated->assertSee('Aksi: Diubah');

    $byLog = $this->get(route('admin.activity.index', ['log' => 'category']))->assertOk();
    expect($byLog->viewData('activities')->total())->toBe(1);
    $byLog->assertSee('Budaya Sumba');

    $bySearch = $this->get(route('admin.activity.index', ['q' => 'Festival Pasola']))->assertOk();
    expect($bySearch->viewData('activities')->total())->toBe(2);

    $byCauser = $this->get(route('admin.activity.index', ['q' => 'Admin Audit']))->assertOk();
    expect($byCauser->viewData('activities')->total())->toBe(3);

    $empty = $this->get(route('admin.activity.index', ['q' => 'tidak-ada-yang-cocok-xyz']))->assertOk();
    expect($empty->viewData('activities')->total())->toBe(0);
    $empty->assertSee('Tidak ada aktivitas yang cocok')->assertSee('Reset filter');

    $future = $this->get(route('admin.activity.index', ['from' => now()->addDay()->toDateString()]))->assertOk();
    expect($future->viewData('activities')->total())->toBe(0);
});

test('pengurutan terbaru dan terlama berjalan sesuai pilihan', function () {
    Activity::query()->delete();

    $this->actingAs($this->admin);

    $first = makeAuditArticle($this->category, ['title' => 'Artikel Urutan Pertama']);
    $second = makeAuditArticle($this->category, ['title' => 'Artikel Urutan Kedua']);

    $latest = $this->get(route('admin.activity.index'))->assertOk();
    expect($latest->viewData('activities')->first()['subject_label'])->toBe($second->title);

    $oldest = $this->get(route('admin.activity.index', ['sort' => 'oldest']))->assertOk();
    $oldest->assertSee('Urutan: Terlama');
    expect($oldest->viewData('activities')->first()['subject_label'])->toBe($first->title);
});

test('password dan remember token tidak pernah disimpan di log aktivitas', function () {
    $this->actingAs($this->admin);

    $user = User::factory()->create([
        'name' => 'Pengguna Rahasia',
        'email' => 'rahasia@example.test',
        'password' => bcrypt('RahasiaSekali123!'),
    ]);
    $user->update(['name' => 'Pengguna Diubah']);

    $activities = Activity::query()
        ->where('subject_type', User::class)
        ->where('subject_id', $user->id)
        ->get();

    expect($activities)->not->toBeEmpty();

    foreach ($activities as $activity) {
        $payload = json_encode([
            $activity->attribute_changes?->toArray(),
            $activity->properties?->toArray(),
        ]);

        expect($payload)
            ->not->toContain('password')
            ->not->toContain('remember_token')
            ->not->toContain('$2y$');
    }
});

test('sesi masuk pengguna tercatat di log aktivitas', function () {
    Activity::query()->delete();

    event(new Login('web', $this->admin, false));

    $activity = Activity::query()->where('log_name', 'auth')->where('event', 'login')->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($this->admin->id);
    expect($activity->description)->toBe('Masuk ke portal');
    expect($activity->properties->get('ip'))->not->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('admin.activity.index', ['event' => 'login']))
        ->assertOk()
        ->assertSee('Masuk ke portal')
        ->assertSee('Aksi: Masuk');
});

test('perubahan role pengguna tercatat sebagai aktivitas', function () {
    $target = User::factory()->create(['name' => 'Target Role']);
    Activity::query()->delete();

    $this->actingAs($this->admin)
        ->postJson(route('admin.users.roles', $target->id), ['roles' => ['editor']])
        ->assertOk();

    $activity = Activity::query()->where('event', 'role_changed')->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($this->admin->id);
    expect($activity->subject_id)->toBe($target->id);
    expect($activity->properties->get('old_roles'))->toBe([]);
    expect($activity->properties->get('new_roles'))->toBe(['editor']);

    $this->get(route('admin.activity.index', ['log' => 'user']))
        ->assertOk()
        ->assertSee('Mengubah role pengguna')
        ->assertSee('editor');
});

test('moderasi komentar tercatat dengan status lama dan baru tanpa mencatat komentar publik baru', function () {
    $article = makeAuditArticle($this->category);
    Activity::query()->delete();

    $comment = Comment::create([
        'article_id' => $article->id,
        'name' => 'Pembaca Audit',
        'email' => 'pembaca.audit@example.test',
        'body' => 'Komentar untuk diaudit.',
        'status' => 'pending',
    ]);

    expect(Activity::query()->where('log_name', 'comment')->count())->toBe(0);

    $this->actingAs($this->admin)
        ->post(route('admin.comments.approve', $comment->id))
        ->assertRedirect();

    $activity = Activity::query()->where('log_name', 'comment')->where('event', 'updated')->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($this->admin->id);
    expect($activity->attribute_changes->get('old')['status'])->toBe('pending');
    expect($activity->attribute_changes->get('attributes')['status'])->toBe('approved');

    $this->get(route('admin.activity.index', ['log' => 'comment']))
        ->assertOk()
        ->assertSee('Mengubah Komentar')
        ->assertSee('Disetujui');
});

test('halaman menampilkan aktivitas sistem dan meringkas perubahan panjang yang dapat dibuka', function () {
    Activity::query()->delete();

    $article = makeAuditArticle($this->category, ['title' => 'Artikel Sistem']);
    $article->update([
        'title' => 'Judul Baru Sistem',
        'excerpt' => str_repeat('Ringkasan panjang ', 20),
        'status' => 'published',
        'is_breaking' => true,
        'location_short' => 'Waikabubak',
        'scheduled_at' => now()->addDay(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('Sistem')
        ->assertSee('Mengubah Berita')
        ->assertSee('perubahan lainnya')
        ->assertSee('Ya');
});

test('log aktivitas tidak mencatat kenaikan jumlah views artikel', function () {
    $article = makeAuditArticle($this->category, ['status' => 'published']);
    Activity::query()->delete();

    $article->increment('views');
    $article->increment('views', 5);

    expect(Activity::query()->where('log_name', 'article')->count())->toBe(0);
});

test('nilai pengaturan sensitif disamarkan di database dan halaman log', function () {
    $this->actingAs($this->admin);
    Activity::query()->delete();

    Setting::updateOrCreate(['key' => 'site_name'], ['value' => 'Portal Sumba']);
    $aiSetting = Setting::updateOrCreate(['key' => 'ai_api_key'], ['value' => 'sk-rahasia-awal-12345']);
    Setting::updateOrCreate(['key' => 'ai_api_key'], ['value' => 'sk-rahasia-baru-67890']);

    $activities = Activity::query()->where('log_name', 'setting')->orderBy('id')->get();

    $payload = json_encode($activities->map(fn (Activity $activity) => [
        $activity->attribute_changes?->toArray(),
        $activity->properties?->toArray(),
    ])->all());

    expect($payload)
        ->not->toContain('sk-rahasia-awal')
        ->not->toContain('sk-rahasia-baru');

    $aiCreated = $activities->first(fn (Activity $activity) => $activity->event === 'created'
        && $activity->subject_type === Setting::class
        && (int) $activity->subject_id === (int) $aiSetting->id);
    $aiUpdated = $activities->first(fn (Activity $activity) => $activity->event === 'updated'
        && $activity->subject_type === Setting::class
        && (int) $activity->subject_id === (int) $aiSetting->id);

    expect($aiCreated)->not->toBeNull();
    expect($aiCreated->attribute_changes->get('attributes')['value'])->toBe('[disembunyikan]');
    expect($aiUpdated)->not->toBeNull();
    expect($aiUpdated->attribute_changes->get('old')['value'])->toBe('[disembunyikan]');
    expect($aiUpdated->attribute_changes->get('attributes')['value'])->toBe('[diperbarui]');

    $siteName = $activities->first(fn (Activity $activity) => $activity->event === 'created'
        && ($activity->attribute_changes?->get('attributes')['key'] ?? null) === 'site_name');
    expect($siteName->attribute_changes->get('attributes')['value'])->toBe('Portal Sumba');

    // Baris log lama yang terlanjur menyimpan nilai mentah tetap disamarkan saat ditampilkan.
    Activity::create([
        'log_name' => 'setting',
        'description' => 'Membuat Pengaturan',
        'event' => 'created',
        'subject_type' => Setting::class,
        'subject_id' => 999999,
        'attribute_changes' => [
            'attributes' => ['key' => 'ai_api_key', 'value' => 'sk-bocor-lama-999'],
        ],
        'properties' => ['token' => 'tok-bocor-888'],
    ]);

    $this->get(route('admin.activity.index', ['log' => 'setting']))
        ->assertOk()
        ->assertSee('Portal Sumba')
        ->assertSee('[disembunyikan]')
        ->assertSee('[diperbarui]')
        ->assertDontSee('sk-rahasia')
        ->assertDontSee('sk-bocor-lama')
        ->assertDontSee('tok-bocor');
});

test('perubahan definisi role dan izin tercatat di log aktivitas', function () {
    Activity::query()->delete();

    $permission = Permission::firstOrCreate(['name' => 'uji_kelola', 'guard_name' => 'web']);

    $this->actingAs($this->admin)
        ->postJson(route('admin.permissions.store'), ['name' => 'uji_izin_baru'])
        ->assertOk();

    $permissionActivity = Activity::query()->where('log_name', 'permission')->where('event', 'created')->first();
    expect($permissionActivity)->not->toBeNull();
    expect($permissionActivity->properties->get('name'))->toBe('uji_izin_baru');

    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), [
            'name' => 'role-audit',
            'permissions' => [$permission->id],
        ])
        ->assertRedirect();

    $role = Role::query()->where('name', 'role-audit')->firstOrFail();
    $created = Activity::query()->where('log_name', 'role')->where('event', 'created')->where('subject_id', $role->id)->first();
    expect($created)->not->toBeNull();
    expect($created->properties->get('permissions'))->toBe(['uji_kelola']);

    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', $role->id), [
            'name' => 'role-audit-baru',
            'permissions' => [],
        ])
        ->assertRedirect();

    $updated = Activity::query()->where('log_name', 'role')->where('event', 'updated')->where('subject_id', $role->id)->first();
    expect($updated)->not->toBeNull();
    expect($updated->properties->get('old_name'))->toBe('role-audit');
    expect($updated->properties->get('new_name'))->toBe('role-audit-baru');
    expect($updated->properties->get('old_permissions'))->toBe(['uji_kelola']);
    expect($updated->properties->get('new_permissions'))->toBe([]);

    $this->actingAs($this->admin)
        ->get(route('admin.activity.index', ['log' => 'role']))
        ->assertOk()
        ->assertSee('Mengubah role')
        ->assertSee('role-audit-baru')
        ->assertSee('Izin');

    $this->actingAs($this->admin)
        ->delete(route('admin.roles.destroy', $role->id))
        ->assertRedirect();

    $deleted = Activity::query()->where('log_name', 'role')->where('event', 'deleted')->where('subject_id', $role->id)->first();
    expect($deleted)->not->toBeNull();
    expect($deleted->properties->get('name'))->toBe('role-audit-baru');
});

test('perubahan role melalui Livewire tercatat sebagai role_changed', function () {
    $target = User::factory()->create(['name' => 'Target Livewire', 'email' => 'livewire@example.test']);
    $target->assignRole('writer');
    Activity::query()->delete();

    $this->actingAs($this->admin);

    Livewire::test(UserEdit::class, ['user' => $target])
        ->set('role', 'editor')
        ->call('submit')
        ->assertHasNoErrors();

    $activity = Activity::query()->where('log_name', 'user')->where('event', 'role_changed')->first();

    expect($activity)->not->toBeNull();
    expect($activity->subject_id)->toBe($target->id);
    expect($activity->properties->get('old_roles'))->toBe(['writer']);
    expect($activity->properties->get('new_roles'))->toBe(['editor']);
});

test('pencarian subjek tidak mencocokkan tipe subjek yang tidak relevan', function () {
    $article = makeAuditArticle($this->category);
    $comment = Comment::create([
        'article_id' => $article->id,
        'name' => 'Pembaca Pencarian',
        'email' => 'pencarian@example.test',
        'body' => 'Isi komentar pencarian.',
        'status' => 'pending',
    ]);
    Activity::query()->delete();

    $this->actingAs($this->admin)
        ->post(route('admin.comments.approve', $comment->id))
        ->assertRedirect();

    expect(Activity::query()->where('log_name', 'comment')->count())->toBe(1);

    $result = $this->actingAs($this->admin)
        ->get(route('admin.activity.index', ['q' => 'tidak-ada-yang-cocok-xyz']))
        ->assertOk();

    expect($result->viewData('activities')->total())->toBe(0);
});

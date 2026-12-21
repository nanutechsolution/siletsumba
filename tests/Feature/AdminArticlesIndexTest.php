<?php
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->categoryA = Category::create(['name' => 'Sumba Barat', 'slug' => 'sumba-barat']);
    $this->categoryB = Category::create(['name' => 'Ekonomi', 'slug' => 'ekonomi']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->writer = User::factory()->create();
    $this->writer->assignRole('writer');
    $this->otherWriter = User::factory()->create();
    $this->otherWriter->assignRole('writer');
});

function adminIndexArticle(User $user, Category $category, array $overrides = []): Article
{
    return Article::create(array_merge([
        'title' => 'Judul Artikel Uji',
        'slug' => 'judul-artikel-uji-' . uniqid(),
        'content' => '<p>Isi artikel.</p>',
        'excerpt' => 'Ringkasan artikel uji.',
        'category_id' => $category->id,
        'status' => 'published',
        'location_short' => 'Waikabubak',
        'is_breaking' => false,
        'user_id' => $user->id,
        'views' => 10,
    ], $overrides));
}

test('halaman manajemen berita menampilkan ringkasan, filter, dan pencarian', function () {
    adminIndexArticle($this->admin, $this->categoryA, ['title' => 'Pasar Waikabubak Ramai', 'status' => 'published', 'views' => 120]);
    adminIndexArticle($this->admin, $this->categoryB, ['title' => 'Draf Kebijakan Baru', 'status' => 'draft', 'views' => 5]);
    adminIndexArticle($this->admin, $this->categoryB, ['title' => 'Jadwal Festival Budaya', 'status' => 'scheduled', 'scheduled_at' => now()->addDay(), 'is_breaking' => true]);

    $response = $this->actingAs($this->admin)->get(route('admin.articles.index'));

    $response->assertOk()
        ->assertSee('Manajemen Berita')
        ->assertSee('Total Berita')
        ->assertSee('Cari berita')
        ->assertSee('Pasar Waikabubak Ramai')
        ->assertSee('Draf Kebijakan Baru')
        ->assertSee('Jadwal Festival Budaya')
        ->assertSee('135');
});

test('pencarian dan filter berita di admin bekerja', function () {
    adminIndexArticle($this->admin, $this->categoryA, ['title' => 'Pasar Waikabubak Ramai', 'excerpt' => 'Harga sayur naik.']);
    adminIndexArticle($this->admin, $this->categoryB, ['title' => 'Draf Kebijakan Baru', 'status' => 'draft']);
    adminIndexArticle($this->admin, $this->categoryB, ['title' => 'Jadwal Festival Budaya', 'status' => 'scheduled', 'is_breaking' => true, 'scheduled_at' => now()->addDay()]);

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['q' => 'Pasar']))
        ->assertOk()
        ->assertSee('Pasar Waikabubak Ramai')
        ->assertDontSee('Draf Kebijakan Baru');

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['q' => 'sayur']))
        ->assertOk()
        ->assertSee('Pasar Waikabubak Ramai')
        ->assertDontSee('Jadwal Festival Budaya');

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['status' => 'draft']))
        ->assertOk()
        ->assertSee('Draf Kebijakan Baru')
        ->assertDontSee('Pasar Waikabubak Ramai');

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['category' => $this->categoryB->id]))
        ->assertOk()
        ->assertSee('Draf Kebijakan Baru')
        ->assertSee('Jadwal Festival Budaya')
        ->assertDontSee('Pasar Waikabubak Ramai');

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['breaking' => 1]))
        ->assertOk()
        ->assertSee('Jadwal Festival Budaya')
        ->assertDontSee('Draf Kebijakan Baru');

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['q' => 'tidak-ada-yang-cocok']))
        ->assertOk()
        ->assertSee('Tidak ada berita yang cocok');

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['status' => 'tidak-valid']))
        ->assertSessionHasErrors('status');
});

test('pengurutan berita di admin bekerja', function () {
    adminIndexArticle($this->admin, $this->categoryA, ['title' => 'Berita Views Rendah', 'views' => 3, 'created_at' => now()->subDays(2)]);
    adminIndexArticle($this->admin, $this->categoryA, ['title' => 'Berita Views Tinggi', 'views' => 900, 'created_at' => now()->subDay()]);

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['sort' => 'views']))
        ->assertOk()
        ->assertSeeInOrder(['Berita Views Tinggi', 'Berita Views Rendah']);

    $this->actingAs($this->admin)->get(route('admin.articles.index', ['sort' => 'title']))
        ->assertOk()
        ->assertSeeInOrder(['Berita Views Rendah', 'Berita Views Tinggi']);
});

test('penulis hanya melihat dan mencari berita miliknya di manajemen berita', function () {
    adminIndexArticle($this->writer, $this->categoryA, ['title' => 'Tulisan Saya Sendiri']);
    adminIndexArticle($this->otherWriter, $this->categoryA, ['title' => 'Tulisan Penulis Lain']);

    $this->actingAs($this->writer)->get(route('admin.articles.index'))
        ->assertOk()
        ->assertSee('Tulisan Saya Sendiri')
        ->assertDontSee('Tulisan Penulis Lain')
        ->assertDontSee('id="mass-delete-form"', false);

    $this->actingAs($this->writer)->get(route('admin.articles.index', ['q' => 'Penulis Lain']))
        ->assertOk()
        ->assertDontSee('Tulisan Penulis Lain')
        ->assertSee('Tidak ada berita yang cocok');
});

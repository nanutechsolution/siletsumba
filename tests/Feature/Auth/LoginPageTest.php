<?php

use App\Models\User;

test('halaman login menampilkan formulir dan identitas portal', function () {
    $response = $this->get('/login');

    $response->assertOk();
    $response->assertSee('Selamat datang kembali');
    $response->assertSee('Portal Redaksi');
    $response->assertSee('name="email"', false);
    $response->assertSee('name="password"', false);
    $response->assertSee('name="remember"', false);
    $response->assertSee('Lupa kata sandi?');
    $response->assertSee('noindex, nofollow', false);
});

test('login dengan kredensial salah menampilkan pesan berbahasa indonesia', function () {
    $user = User::factory()->create();

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'kata-sandi-salah',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors([
        'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
    ]);
});

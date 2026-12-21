<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

test('admin password can be reset with a generated password', function () {
    $user = User::factory()->create([
        'email' => 'admin@example.com',
        'role' => 'admin',
    ]);

    $exitCode = Artisan::call('admin:reset-password', [
        'email' => 'admin@example.com',
        '--generate' => true,
    ]);

    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->toContain('Password untuk admin@example.com berhasil direset.');

    preg_match('/Password baru\s*:\s*(\S+)/', $output, $matches);

    expect($matches[1] ?? null)->not->toBeNull();

    $generatedPassword = $matches[1];

    expect(strlen($generatedPassword))->toBe(24)
        ->and($generatedPassword)->toMatch('/[A-Z]/')
        ->and($generatedPassword)->toMatch('/[a-z]/')
        ->and($generatedPassword)->toMatch('/[0-9]/')
        ->and($generatedPassword)->toMatch('/[^A-Za-z0-9]/')
        ->and(Hash::check($generatedPassword, $user->refresh()->password))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse();
});

test('admin password can be reset using interactive prompts', function () {
    $user = User::factory()->create([
        'email' => 'admin-interactive@example.com',
        'role' => 'admin',
    ]);

    $this->artisan('admin:reset-password', [
        'email' => 'admin-interactive@example.com',
    ])
        ->expectsQuestion('Password baru', 'StrongPass!123')
        ->expectsQuestion('Ulangi password baru', 'StrongPass!123')
        ->expectsOutputToContain('berhasil direset')
        ->assertSuccessful();

    expect(Hash::check('StrongPass!123', $user->refresh()->password))->toBeTrue();
});

test('weak password is rejected and old password remains unchanged', function () {
    $user = User::factory()->create([
        'email' => 'weak@example.com',
        'role' => 'admin',
    ]);

    $originalPassword = $user->password;

    $this->artisan('admin:reset-password', [
        'email' => 'weak@example.com',
    ])
        ->expectsQuestion('Password baru', 'lemah')
        ->expectsQuestion('Ulangi password baru', 'lemah')
        ->expectsQuestion('Password baru', 'lemah')
        ->expectsQuestion('Ulangi password baru', 'lemah')
        ->expectsQuestion('Password baru', 'lemah')
        ->expectsQuestion('Ulangi password baru', 'lemah')
        ->expectsOutputToContain('Terlalu banyak percobaan gagal')
        ->assertFailed();

    expect($user->refresh()->password)->toBe($originalPassword);
});

test('password longer than 72 characters is rejected', function () {
    $user = User::factory()->create([
        'email' => 'toolong@example.com',
        'role' => 'admin',
    ]);

    $longPassword = str_repeat('Aa1!', 20);

    $this->artisan('admin:reset-password', [
        'email' => 'toolong@example.com',
    ])
        ->expectsQuestion('Password baru', $longPassword)
        ->expectsQuestion('Ulangi password baru', $longPassword)
        ->expectsQuestion('Password baru', $longPassword)
        ->expectsQuestion('Ulangi password baru', $longPassword)
        ->expectsQuestion('Password baru', $longPassword)
        ->expectsQuestion('Ulangi password baru', $longPassword)
        ->expectsOutputToContain('Password maksimal 72 karakter')
        ->assertFailed();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('reset fails when the email is not registered, even with --force', function () {
    $this->artisan('admin:reset-password', [
        'email' => 'tidak-ada@example.com',
        '--generate' => true,
    ])
        ->expectsOutputToContain('tidak ditemukan')
        ->assertFailed();

    $this->artisan('admin:reset-password', [
        'email' => 'tidak-ada@example.com',
        '--generate' => true,
        '--force' => true,
    ])
        ->expectsOutputToContain('tidak ditemukan')
        ->assertFailed();
});

test('non-admin account is refused unless --force is given', function () {
    $user = User::factory()->create([
        'email' => 'writer@example.com',
        'role' => 'writer',
    ]);

    $originalPassword = $user->password;

    $this->artisan('admin:reset-password', [
        'email' => 'writer@example.com',
        '--generate' => true,
    ])
        ->expectsOutputToContain('bukan admin')
        ->assertFailed();

    expect($user->refresh()->password)->toBe($originalPassword);

    $this->artisan('admin:reset-password', [
        'email' => 'writer@example.com',
        '--generate' => true,
        '--force' => true,
    ])
        ->expectsOutputToContain('dilanjutkan karena opsi --force')
        ->expectsOutputToContain('berhasil direset')
        ->assertSuccessful();

    expect(Hash::check('password', $user->refresh()->password))->toBeFalse();
});

test('user with spatie admin role is accepted even when legacy role column differs', function () {
    $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $user = User::factory()->create([
        'email' => 'spatie-admin@example.com',
        'role' => 'writer',
    ]);
    $user->assignRole($role);

    $this->artisan('admin:reset-password', [
        'email' => 'spatie-admin@example.com',
        '--generate' => true,
    ])
        ->expectsOutputToContain('berhasil direset')
        ->assertSuccessful();

    expect(Hash::check('password', $user->refresh()->password))->toBeFalse();
});

test('user with non-admin spatie role is refused even when legacy role column says admin', function () {
    $role = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);

    $user = User::factory()->create([
        'email' => 'spatie-editor@example.com',
        'role' => 'admin',
    ]);
    $user->assignRole($role);

    $originalPassword = $user->password;

    $this->artisan('admin:reset-password', [
        'email' => 'spatie-editor@example.com',
        '--generate' => true,
    ])
        ->expectsOutputToContain('bukan admin')
        ->assertFailed();

    expect($user->refresh()->password)->toBe($originalPassword);
});

test('super-admin account is accepted', function () {
    $user = User::factory()->create([
        'email' => 'super-admin@example.com',
        'role' => 'super-admin',
    ]);

    $this->artisan('admin:reset-password', [
        'email' => 'super-admin@example.com',
        '--generate' => true,
    ])
        ->expectsOutputToContain('berhasil direset')
        ->assertSuccessful();

    expect(Hash::check('password', $user->refresh()->password))->toBeFalse();
});

test('direct reset is refused in non-interactive mode without --generate', function () {
    $user = User::factory()->create([
        'email' => 'noninteractive@example.com',
        'role' => 'admin',
    ]);

    $this->artisan('admin:reset-password', [
        'email' => 'noninteractive@example.com',
        '--no-interaction' => true,
    ])
        ->expectsOutputToContain('--generate')
        ->assertFailed();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('reset invalidates only target tokens, sessions, and remember token', function () {
    config(['session.driver' => 'database']);

    $target = User::factory()->create([
        'email' => 'target@example.com',
        'role' => 'admin',
    ]);

    $other = User::factory()->create([
        'email' => 'other@example.com',
        'role' => 'admin',
    ]);

    $targetRemember = $target->remember_token;
    $otherRemember = $other->remember_token;

    DB::table('password_reset_tokens')->insert([
        ['email' => $target->email, 'token' => 'target-token', 'created_at' => now()],
        ['email' => $other->email, 'token' => 'other-token', 'created_at' => now()],
    ]);

    DB::table('sessions')->insert([
        [
            'id' => Str::random(40),
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => base64_encode('target-payload'),
            'last_activity' => now()->timestamp,
        ],
        [
            'id' => Str::random(40),
            'user_id' => $other->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => base64_encode('other-payload'),
            'last_activity' => now()->timestamp,
        ],
    ]);

    $this->artisan('admin:reset-password', [
        'email' => $target->email,
        '--generate' => true,
    ])->assertSuccessful();

    $target->refresh();
    $other->refresh();

    expect(DB::table('password_reset_tokens')->where('email', $target->email)->exists())->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', $other->email)->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $target->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $other->id)->exists())->toBeTrue()
        ->and($target->remember_token)->not->toBe($targetRemember)
        ->and($other->remember_token)->toBe($otherRemember);
});

test('audit log contains no password or credential hash', function () {
    Log::spy();

    $user = User::factory()->create([
        'email' => 'audit@example.com',
        'role' => 'admin',
    ]);

    Artisan::call('admin:reset-password', [
        'email' => 'audit@example.com',
        '--generate' => true,
    ]);

    $output = Artisan::output();

    preg_match('/Password baru\s*:\s*(\S+)/', $output, $matches);

    $password = $matches[1] ?? '';
    $hash = $user->refresh()->password;

    expect($password)->not->toBe('');

    Log::shouldHaveReceived('notice')
        ->once()
        ->withArgs(function (string $message, array $context) use ($password, $hash) {
            $encoded = json_encode($context);

            expect($encoded)->not->toContain($password)
                ->and($encoded)->not->toContain($hash)
                ->and($context)->not->toHaveKey('password')
                ->and($context)->not->toHaveKey('remember_token')
                ->and($context)->toHaveKeys(['user_id', 'email', 'generated', 'forced', 'operator']);

            return true;
        });
});

test('database failure does not leak password or query bindings to log or output', function () {
    Log::spy();

    $user = User::factory()->create([
        'email' => 'failure@example.com',
        'role' => 'admin',
    ]);

    User::saving(function (): void {
        throw new RuntimeException('SENSITIVE_QUERY_BINDING');
    });

    $this->artisan('admin:reset-password', [
        'email' => 'failure@example.com',
    ])
        ->expectsQuestion('Password baru', 'StrongPass!123')
        ->expectsQuestion('Ulangi password baru', 'StrongPass!123')
        ->expectsOutputToContain('Gagal menyimpan password baru')
        ->doesntExpectOutputToContain('SENSITIVE_QUERY_BINDING')
        ->doesntExpectOutputToContain('StrongPass!123')
        ->assertFailed();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();

    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(function (string $message, array $context) {
            $encoded = json_encode($context);

            expect($encoded)->not->toContain('SENSITIVE_QUERY_BINDING')
                ->and($encoded)->not->toContain('StrongPass!123')
                ->and($context)->not->toHaveKey('exception')
                ->and($context)->toHaveKey('exception_class');

            return true;
        });
});

test('reset link can be sent by email using --send-link without changing password', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'sendlink@example.com',
        'role' => 'admin',
    ]);

    $this->artisan('admin:reset-password', [
        'email' => 'sendlink@example.com',
        '--send-link' => true,
    ])
        ->expectsOutputToContain('Tautan reset password telah dikirim')
        ->assertSuccessful();

    Notification::assertSentTo($user, ResetPassword::class);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('send-link warns about local APP_URL and log mailer', function () {
    Notification::fake();

    config([
        'mail.default' => 'log',
        'app.url' => 'http://127.0.0.1:9090',
    ]);

    $user = User::factory()->create([
        'email' => 'sendlink-warning@example.com',
        'role' => 'admin',
    ]);

    $this->artisan('admin:reset-password', [
        'email' => 'sendlink-warning@example.com',
        '--send-link' => true,
    ])
        ->expectsOutputToContain('APP_URL saat ini [http://127.0.0.1:9090]')
        ->expectsOutputToContain('Mailer saat ini [log]')
        ->assertSuccessful();
});

test('--generate and --send-link cannot be combined', function () {
    $user = User::factory()->create([
        'email' => 'conflict@example.com',
        'role' => 'admin',
    ]);

    $this->artisan('admin:reset-password', [
        'email' => $user->email,
        '--generate' => true,
        '--send-link' => true,
    ])
        ->expectsOutputToContain('tidak bisa digunakan bersamaan')
        ->assertExitCode(2);
});

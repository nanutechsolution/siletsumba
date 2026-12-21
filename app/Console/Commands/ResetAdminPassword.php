<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

class ResetAdminPassword extends Command
{
    /**
     * Nama dan signature command.
     *
     * @var string
     */
    protected $signature = 'admin:reset-password
                            {email? : Alamat email akun admin}
                            {--generate : Buat password acak yang kuat dan tampilkan sekali}
                            {--send-link : Kirim tautan reset password lewat email (bukan reset langsung)}
                            {--force : Izinkan reset untuk akun yang bukan admin}';

    /**
     * Deskripsi command.
     *
     * @var string
     */
    protected $description = 'Reset password akun admin dari terminal (untuk kondisi darurat di server live)';

    /**
     * Jalankan command.
     */
    public function handle(): int
    {
        if ($this->option('generate') && $this->option('send-link')) {
            $this->components->error('Opsi --generate dan --send-link tidak bisa digunakan bersamaan.');

            return self::INVALID;
        }

        $email = $this->resolveEmail();

        if ($email === null) {
            return self::FAILURE;
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user) {
            $this->components->error("Akun dengan email [{$email}] tidak ditemukan.");

            return self::FAILURE;
        }

        $isAdmin = $this->isAdmin($user);
        $forced = ! $isAdmin;

        if ($forced && ! $this->option('force')) {
            $roles = $this->roleSummary($user);

            $this->components->error(
                "Akun [{$user->email}] bukan admin (role: {$roles}). Gunakan --force jika tetap ingin mereset password akun ini."
            );

            return self::FAILURE;
        }

        if ($forced) {
            $roles = $this->roleSummary($user);
            $this->components->warn(
                "Akun [{$user->email}] bukan admin (role: {$roles}); dilanjutkan karena opsi --force."
            );
        }

        if ($this->option('send-link')) {
            return $this->sendResetLink($user);
        }

        $generate = (bool) $this->option('generate');

        if ($generate) {
            $password = $this->generatePassword();
        } else {
            if (! $this->input->isInteractive()) {
                $this->components->error(
                    'Mode non-interaktif membutuhkan opsi --generate untuk membuat password otomatis.'
                );

                return self::FAILURE;
            }

            $password = $this->askForPassword();

            if ($password === null) {
                return self::FAILURE;
            }
        }

        $sessionDriver = (string) config('session.driver');
        $revokeDatabaseSessions = $sessionDriver === 'database' && Schema::hasTable('sessions');

        try {
            DB::transaction(function () use ($user, $password, $revokeDatabaseSessions): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Batalkan semua tautan reset password yang masih aktif untuk akun target.
                DB::table('password_reset_tokens')
                    ->where('email', $user->email)
                    ->delete();

                // Paksa logout sesi aktif akun target (session driver database).
                if ($revokeDatabaseSessions) {
                    DB::table('sessions')
                        ->where('user_id', $user->getKey())
                        ->delete();
                }
            });
        } catch (Throwable $e) {
            // Jangan memanggil report($e) di sini: QueryException Laravel menyisipkan
            // binding query (hash password & remember_token) ke dalam message.
            Log::error('Password admin gagal direset melalui Artisan.', [
                'user_id' => $user->getKey(),
                'email' => $user->email,
                'exception_class' => $e::class,
                'error_code' => $e->getCode(),
            ]);

            $this->components->error(
                'Gagal menyimpan password baru. Detail teknis tidak ditampilkan demi keamanan; periksa konfigurasi database.'
            );

            return self::FAILURE;
        }

        Log::notice('Password admin direset melalui Artisan.', [
            'user_id' => $user->getKey(),
            'email' => $user->email,
            'generated' => $generate,
            'forced' => $forced,
            'operator' => $this->operator(),
        ]);

        $this->components->info("Password untuk {$user->email} berhasil direset.");

        if ($generate) {
            $this->newLine();
            $this->line("Password baru : {$password}");
            $this->line('Simpan password ini sekarang — password tidak dapat ditampilkan lagi.');
            $this->line('Jangan bagikan atau menyimpan output terminal ini di tempat yang tidak aman.');
            $this->newLine();
        }

        if ($revokeDatabaseSessions) {
            $this->line('Semua sesi aktif akun target telah di-logout dan tautan reset lama telah dibatalkan.');
        } else {
            $this->line('Tautan reset lama telah dibatalkan.');
            $this->components->warn(
                "Driver session [{$sessionDriver}] tidak memakai tabel sessions; sesi aktif akun target tidak dapat dicabut otomatis. Gunakan SESSION_DRIVER=database atau logout manual."
            );
        }

        return self::SUCCESS;
    }

    /**
     * Ambil email target dari argumen atau prompt interaktif.
     */
    private function resolveEmail(): ?string
    {
        $email = $this->argument('email');

        if (! is_string($email) || trim($email) === '') {
            if (! $this->input->isInteractive()) {
                $this->components->error('Alamat email wajib diisi pada mode non-interaktif.');

                return null;
            }

            $email = $this->ask('Alamat email akun admin');
        }

        $email = Str::lower(trim((string) $email));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('Alamat email tidak valid.');

            return null;
        }

        return $email;
    }

    /**
     * Minta password baru dua kali secara tersembunyi dan validasi kekuatannya.
     */
    private function askForPassword(): ?string
    {
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $password = (string) $this->secret('Password baru');
            $confirmation = (string) $this->secret('Ulangi password baru');

            if ($password === '') {
                $this->components->warn('Dibatalkan.');

                return null;
            }

            if ($password !== $confirmation) {
                $this->components->error('Konfirmasi password tidak cocok. Silakan coba lagi.');

                continue;
            }

            $error = $this->validatePassword($password);

            if ($error !== null) {
                $this->components->error($error);

                continue;
            }

            return $password;
        }

        $this->components->error('Terlalu banyak percobaan gagal. Dibatalkan.');

        return null;
    }

    /**
     * Validasi kebijakan password. Mengembalikan pesan error atau null bila valid.
     */
    private function validatePassword(string $password): ?string
    {
        $validator = Validator::make(
            ['password' => $password],
            [
                'password' => [
                    'required',
                    'string',
                    PasswordRule::min(12)->max(72)->mixedCase()->numbers()->symbols(),
                ],
            ],
            [
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal :min karakter.',
                'password.max' => 'Password maksimal :max karakter.',
                'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
                'password.numbers' => 'Password harus mengandung minimal satu angka.',
                'password.symbols' => 'Password harus mengandung minimal satu simbol.',
            ]
        );

        if ($validator->fails()) {
            return $validator->errors()->first('password');
        }

        // bcrypt hanya memakai 72 byte pertama; tolak password multibyte yang melebihi batas byte.
        if (strlen($password) > 72) {
            return 'Password terlalu panjang (maksimal 72 byte untuk hashing bcrypt).';
        }

        return null;
    }

    /**
     * Buat password acak 24 karakter yang dijamin memenuhi kebijakan kompleksitas.
     */
    private function generatePassword(): string
    {
        $sets = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnopqrstuvwxyz',
            '23456789',
            '!@#$%^&*()-_=+',
        ];

        $pool = implode('', $sets);

        do {
            $characters = [];

            foreach ($sets as $set) {
                $characters[] = $set[random_int(0, strlen($set) - 1)];
            }

            while (count($characters) < 24) {
                $characters[] = $pool[random_int(0, strlen($pool) - 1)];
            }

            for ($i = count($characters) - 1; $i > 0; $i--) {
                $j = random_int(0, $i);
                [$characters[$i], $characters[$j]] = [$characters[$j], $characters[$i]];
            }

            $password = implode('', $characters);
        } while ($this->validatePassword($password) !== null);

        return $password;
    }

    /**
     * Kirim tautan reset password ke email akun.
     */
    private function sendResetLink(User $user): int
    {
        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $e) {
            Log::error('Tautan reset password admin gagal dikirim melalui Artisan.', [
                'user_id' => $user->getKey(),
                'email' => $user->email,
                'exception_class' => $e::class,
                'error_code' => $e->getCode(),
                'mailer' => config('mail.default'),
            ]);

            $this->components->error(
                'Gagal mengirim tautan reset password. Periksa konfigurasi MAIL_* di server dan log aplikasi.'
            );

            return self::FAILURE;
        }

        if ($status === Password::RESET_LINK_SENT) {
            $this->components->info("Tautan reset password telah dikirim ke {$user->email}.");

            $appUrl = (string) config('app.url');

            if ($appUrl === '' || Str::contains($appUrl, ['localhost', '127.0.0.1'])) {
                $this->components->warn(
                    "APP_URL saat ini [{$appUrl}] mengarah ke lokal; tautan di email bisa tidak bisa dibuka dari production."
                );
            } elseif (app()->environment('production') && ! Str::startsWith($appUrl, 'https://')) {
                $this->components->warn(
                    "APP_URL saat ini [{$appUrl}] belum menggunakan HTTPS; tautan reset tidak aman dikirim lewat email."
                );
            }

            if (config('mail.default') === 'log') {
                $this->components->warn(
                    'Mailer saat ini [log]: email tidak dikirim sungguhan dan token reset tertulis di storage/logs/laravel.log. Gunakan SMTP untuk production.'
                );
            }

            return self::SUCCESS;
        }

        $this->components->error(__($status));

        return self::FAILURE;
    }

    /**
     * Cek apakah user memiliki role admin/super-admin.
     *
     * Bila user memiliki role Spatie, role Spatie menjadi acuan utama.
     * Kolom users.role dipakai sebagai fallback untuk data lama tanpa role Spatie.
     */
    private function isAdmin(User $user): bool
    {
        try {
            $roles = $user->getRoleNames();

            if ($roles->isNotEmpty()) {
                return $roles->contains(
                    fn (string $role): bool => in_array($role, ['admin', 'super-admin'], true)
                );
            }
        } catch (Throwable) {
            // Fallback ke kolom role bila tabel Spatie belum tersedia.
        }

        return in_array($user->role, ['admin', 'super-admin'], true);
    }

    /**
     * Ringkasan role user untuk pesan error.
     */
    private function roleSummary(User $user): string
    {
        $roles = [];

        if (is_string($user->role) && $user->role !== '') {
            $roles[] = $user->role;
        }

        try {
            $roles = array_merge($roles, $user->getRoleNames()->all());
        } catch (Throwable) {
            // Abaikan bila tabel role belum tersedia.
        }

        $roles = array_values(array_unique($roles));

        return $roles === [] ? 'tidak ada' : implode(', ', $roles);
    }

    /**
     * Identitas OS user yang menjalankan command untuk audit log.
     */
    private function operator(): ?string
    {
        if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
            $info = posix_getpwuid(posix_geteuid());

            if (is_array($info) && isset($info['name']) && is_string($info['name'])) {
                return $info['name'];
            }
        }

        $user = getenv('USER') ?: getenv('USERNAME');

        if (is_string($user) && $user !== '') {
            return $user;
        }

        return get_current_user() ?: null;
    }
}

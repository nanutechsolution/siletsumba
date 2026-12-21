<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Pemulihan Password Admin (Darurat / Live)

Jika admin lupa password dan email reset belum bisa dikirim, jalankan command berikut di terminal server:

```bash
# Buat password acak yang kuat (ditampilkan sekali di terminal)
php artisan admin:reset-password admin@portal.com --generate

# Masukkan password baru sendiri secara tersembunyi (interaktif)
php artisan admin:reset-password admin@portal.com

# Kirim tautan reset password lewat email (butuh konfigurasi MAIL_* yang benar)
php artisan admin:reset-password admin@portal.com --send-link
```

Yang dilakukan command ini:

- Hanya mereset akun dengan role `admin` / `super-admin` (role Spatie menjadi acuan utama, kolom `users.role` sebagai fallback); gunakan `--force` untuk mengizinkan akun role lain.
- Meminta password 12–72 karakter dengan kombinasi huruf besar, huruf kecil, angka, dan simbol.
- Otomatis me-logout semua sesi aktif akun target (bila `SESSION_DRIVER=database`) serta membatalkan tautan reset password yang masih berlaku.
- Audit log hanya mencatat metadata aman (tanpa password, hash, atau token) di `storage/logs/laravel.log`.

Untuk mengaktifkan fitur "Lupa Password" lewat email di server live, lengkapi konfigurasi SMTP di `.env`
(`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`)
lalu jalankan `php artisan config:clear`.

## Notifikasi Komentar (In-App, WhatsApp, Email)

Saat pembaca mengirim komentar valid (lolos filter spam, status `pending`), sistem membuat
notifikasi moderasi untuk role Spatie `admin`, `editor`, dan `super-admin`. Role `writer` tidak
menerima dan tidak dapat mengakses notifikasi redaksi.

### 1. Notifikasi in-app

- Selalu aktif tanpa konfigurasi tambahan dan tetap berjalan walau Fonnte/email mati.
- Ikon lonceng + badge jumlah komentar pending tampil di topbar seluruh halaman admin untuk moderator.
- Dropdown menampilkan maksimal 5 komentar pending terbaru: nama pengirim, judul artikel, waktu masuk,
  status, penanda unread/read ("Baru" + titik merah), tautan langsung ke halaman moderasi, dan tombol
  "Tandai semua dibaca". Membuka notifikasi (`?focus=ID`) otomatis menandai notifikasi tersebut dibaca.
- Badge pending dihitung langsung dari tabel `comments`, sehingga otomatis berubah setelah komentar
  disetujui/ditolak. Otorisasi dicek di backend (middleware role + `isModerator()`).

### 2. Notifikasi WhatsApp (Fonnte)

Isi `.env` berikut lalu jalankan `php artisan config:clear`:

```dotenv
FONNTE_TOKEN=token-fonnte-anda
HP_ADMIN=62812xxxxxxx          # opsional: fallback untuk admin/super-admin yang belum punya nomor
FONNTE_TIMEOUT=10
COMMENT_NOTIFICATION_WHATSAPP=true
```

- Nomor penerima utama diambil dari kolom `users.phone`, yang dapat diisi lewat menu **Profil ->
  Nomor WhatsApp** (dinormalisasi ke format `628...`). Bila admin/super-admin belum mengisi nomor,
  `HP_ADMIN` dipakai sebagai fallback. Editor tanpa nomor valid tidak dikirimi WhatsApp.
- Nomor tidak valid, role writer, komentar spam, dan komentar yang sudah ditolak tidak dikirimi notifikasi.
- Pesan hanya berisi nama pengirim, judul artikel, waktu, status pending, dan tautan moderasi.
  Isi komentar lengkap dan email pengirim tidak pernah dimasukkan ke pesan eksternal.
- API key Fonnte hanya dibaca dari config di server dan tidak pernah ditulis ke log/respons.

### 3. Notifikasi email (opsional)

Email hanya diantrekan bila mailer benar-benar dikonfigurasi (misalnya `MAIL_MAILER=smtp`).
Nilai `MAIL_MAILER=log` atau `array` dianggap belum dikonfigurasi sehingga tidak mengantrekan email.
Aktif/nonaktifkan lewat `COMMENT_NOTIFICATION_EMAIL=true|false`.

### 4. Queue dan worker (wajib untuk notifikasi eksternal)

Pengiriman WhatsApp/email selalu melalui job `App\Jobs\SendCommentNotification` di queue
`notifications` (dapat diubah lewat `COMMENT_NOTIFICATION_QUEUE`), sehingga request penyimpanan
komentar tidak menunggu API eksternal. Job memakai `tries=3`, `backoff=10,30,60` detik, mencatat
status `queued/sent/failed/skipped` + error di tabel `comment_notifications`, dan tidak mengirim ulang
notifikasi yang sudah `sent` (unik per komentar + penerima + channel).

Pastikan `.env` produksi memakai queue persisten, misalnya:

```dotenv
QUEUE_CONNECTION=database
```

Lalu jalankan worker di server (disarankan lewat Supervisor/systemd agar otomatis hidup kembali):

```bash
php artisan queue:work --queue=notifications,default --tries=3
# setelah deploy/perubahan kode:
php artisan queue:restart
```

Tanpa worker yang berjalan, notifikasi in-app tetap muncul tetapi WhatsApp/email akan tertahan di
tabel `jobs`. Kegagalan permanen dapat diperiksa di tabel `failed_jobs` atau dengan
`php artisan queue:failed` / `php artisan queue:retry all`. Log pengiriman ada di
`storage/logs/laravel.log` (tanpa token Fonnte).

### 5. Migrasi database

```bash
php artisan migrate
```

Menambahkan tabel `comment_notifications` dan kolom nullable `users.phone`; tidak menghapus data lama.

## Log Aktivitas (Audit Trail)

Setiap tindakan penting redaksi dicatat otomatis ke tabel `activity_log` memakai
`spatie/laravel-activitylog` dan dapat dilihat di menu **Admin -> Sistem -> Log Aktivitas**
(`/admin/activity-log`). Halaman ini hanya bisa diakses role `admin` dan `super-admin`.

### Yang dicatat

- **Model** (hanya perubahan kolom yang benar-benar berubah / dirty):
  `Article` (log `article`), `Category` (`category`), `Tag` (`tag`), `Page` (`page`),
  `Setting` (`setting`), `User` (`user`), dan `Comment` (`comment`, khusus moderasi/ubah/hapus —
  komentar publik baru tidak dicatat agar log tidak penuh).
- **Kenaikan `views` artikel tidak dicatat** (`dontLogIfAttributesChangedOnly(['views'])`).
- **Sesi**: event `login` dan `logout` dicatat di log `auth` beserta IP dan user agent.
- **Hak akses**: perubahan role/izin langsung pengguna dicatat sebagai `role_changed` /
  `permission_changed` di log `user` (relasi Spatie tidak memicu event model).
- **Data sensitif tidak pernah disimpan**: `password`, `remember_token`, `two_factor_secret`,
  dan `two_factor_recovery_codes` dikecualikan lewat `config/activitylog.php`.

### Fitur halaman

- Ringkasan: total aktivitas, aktivitas hari ini, 7 hari terakhir, dan jumlah sesi masuk
  (kartu dapat diklik untuk memfilter).
- Filter: kata kunci (pelaku, judul berita, nama pengguna, keterangan), jenis aksi, jenis data,
  rentang tanggal, dan urutan terbaru/terlama. Filter aktif dapat dilepas satu per satu.
- Tampilan mobile-first (kartu) dan tabel desktop, dengan detail perubahan format
  `nilai lama -> nilai baru`; perubahan yang panjang diringkas dan bisa dibuka.

### Migrasi, retensi, dan konfigurasi

```bash
php artisan migrate                 # membuat tabel activity_log
php artisan schedule:work           # (lokal) agar pembersihan otomatis berjalan
php artisan activitylog:clean       # hapus manual log lebih tua dari clean_after_days
```

- Penjadwal harian (`routes/console.php`) menjalankan `activitylog:clean`; default retensi
  365 hari (`config/activitylog.php` -> `clean_after_days`).
- Nonaktifkan sementara pencatatan dengan `ACTIVITYLOG_ENABLED=false` di `.env` lalu
  `php artisan config:clear`.
- Subjek yang sudah di-soft-delete tetap ditampilkan (`include_soft_deleted_subjects = true`).

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

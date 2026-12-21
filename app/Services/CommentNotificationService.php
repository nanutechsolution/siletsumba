<?php

namespace App\Services;

use App\Jobs\SendCommentNotification;
use App\Models\Comment;
use App\Models\CommentNotification;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CommentNotificationService
{
    /**
     * Dipanggil saat komentar valid (pending) baru disimpan.
     * Tidak pernah melempar exception ke proses penyimpanan komentar.
     */
    public function notifyNewComment(Comment $comment): void
    {
        if ($comment->status !== 'pending') {
            return;
        }

        try {
            $comment->loadMissing('article');
            if (! $comment->article) {
                return;
            }
        } catch (\Throwable $e) {
            $this->logError('Gagal memuat komentar untuk notifikasi.', $comment, null, null, $e);

            return;
        }

        // Notifikasi in-app dibuat langsung (tidak bergantung pada queue/Fonnte).
        try {
            $this->createInAppNotifications($comment);
        } catch (\Throwable $e) {
            $this->logError('Gagal membuat notifikasi in-app komentar.', $comment, null, CommentNotification::CHANNEL_DATABASE, $e);
        }

        // Notifikasi eksternal selalu melalui queue.
        try {
            $this->queueExternalNotifications($comment);
        } catch (\Throwable $e) {
            $this->logError('Gagal mengantrekan notifikasi eksternal komentar.', $comment, null, null, $e);
        }
    }

    /**
     * Daftar moderator aktif (admin, editor, super-admin). Writer tidak pernah ikut.
     *
     * @return Collection<int, User>
     */
    public function moderators(): Collection
    {
        $roles = config('comment_notifications.roles', ['admin', 'editor', 'super-admin']);

        return User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', $roles))
            ->get(['id', 'name', 'email', 'phone', 'is_active']);
    }

    public function whatsappConfigured(): bool
    {
        return (bool) config('comment_notifications.whatsapp.enabled', true)
            && FonnteService::isConfigured();
    }

    public function mailConfigured(): bool
    {
        if (! config('comment_notifications.email.enabled', true)) {
            return false;
        }

        $default = config('mail.default');

        return filled($default) && ! in_array($default, ['log', 'array', 'null'], true);
    }

    /**
     * Penerima WhatsApp: moderator aktif dengan nomor valid.
     * Nomor HP_ADMIN dipakai sebagai fallback untuk admin/super-admin yang belum punya nomor.
     * Nomor yang sama hanya dikirimi satu notifikasi.
     *
     * @param  Collection<int, User>  $moderators
     * @return array<int, array{user: User, phone: string}>
     */
    public function whatsappRecipients(Collection $moderators): array
    {
        if (! $this->whatsappConfigured()) {
            return [];
        }

        $recipients = [];
        $usedPhones = [];

        foreach ($moderators as $user) {
            $phone = FonnteService::normalizePhone($user->phone);
            if (! $phone || isset($usedPhones[$phone])) {
                continue;
            }

            $usedPhones[$phone] = true;
            $recipients[] = ['user' => $user, 'phone' => $phone];
        }

        $fallbackPhone = FonnteService::normalizePhone(config('services.fonnte.admin_phone'));
        if ($fallbackPhone && ! isset($usedPhones[$fallbackPhone])) {
            $fallbackUser = $moderators->first(
                fn (User $user) => $user->hasAnyRole(['admin', 'super-admin'])
                    && ! FonnteService::isValidPhone($user->phone)
            );

            if ($fallbackUser) {
                $usedPhones[$fallbackPhone] = true;
                $recipients[] = ['user' => $fallbackUser, 'phone' => $fallbackPhone];
            }
        }

        return $recipients;
    }

    public function phoneForRecipient(User $user): ?string
    {
        $phone = FonnteService::normalizePhone($user->phone);
        if ($phone) {
            return $phone;
        }

        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return FonnteService::normalizePhone(config('services.fonnte.admin_phone'));
        }

        return null;
    }

    public function buildMessage(Comment $comment): string
    {
        $comment->loadMissing('article');

        $siteName = 'Silet Sumba';
        try {
            $siteName = Setting::query()->where('key', 'site_name')->value('value') ?: $siteName;
        } catch (\Throwable $e) {
            // Pakai fallback bila tabel setting belum tersedia.
        }

        $sender = $this->singleLine($comment->name, 80);
        $articleTitle = $this->singleLine($comment->article?->title ?? 'Artikel tidak diketahui', 140);
        $time = $comment->created_at?->copy()->format('d-m-Y H:i') ?? now()->format('d-m-Y H:i');
        $url = $this->moderationUrl($comment);

        // Sengaja TIDAK menyertakan isi komentar lengkap atau email pengirim.
        return "Notifikasi Komentar Baru - {$siteName}\n\n"
            . "Pengirim: {$sender}\n"
            . "Artikel: {$articleTitle}\n"
            . "Waktu: {$time}\n"
            . "Status: Menunggu moderasi\n\n"
            . "Tinjau di halaman moderasi:\n{$url}\n";
    }

    public function buildSubject(Comment $comment): string
    {
        $comment->loadMissing('article');
        $articleTitle = $this->singleLine($comment->article?->title ?? 'Artikel tidak diketahui', 100);

        return 'Komentar baru menunggu moderasi: ' . $articleTitle;
    }

    public function moderationUrl(Comment $comment): string
    {
        return route('admin.comments.index', ['focus' => $comment->id]);
    }

    protected function createInAppNotifications(Comment $comment): void
    {
        foreach ($this->moderators() as $user) {
            try {
                CommentNotification::firstOrCreate(
                    [
                        'comment_id' => $comment->id,
                        'user_id' => $user->id,
                        'channel' => CommentNotification::CHANNEL_DATABASE,
                    ],
                    [
                        'status' => CommentNotification::STATUS_SENT,
                        'sent_at' => now(),
                    ]
                );
            } catch (\Throwable $e) {
                $this->logError('Gagal membuat notifikasi in-app untuk moderator.', $comment, $user, CommentNotification::CHANNEL_DATABASE, $e);
            }
        }
    }

    protected function queueExternalNotifications(Comment $comment): void
    {
        $moderators = $this->moderators();
        if ($moderators->isEmpty()) {
            return;
        }

        foreach ($this->whatsappRecipients($moderators) as $recipient) {
            $this->queueDelivery($comment, $recipient['user'], CommentNotification::CHANNEL_WHATSAPP);
        }

        if ($this->mailConfigured()) {
            foreach ($moderators as $user) {
                if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                $this->queueDelivery($comment, $user, CommentNotification::CHANNEL_MAIL);
            }
        }
    }

    protected function queueDelivery(Comment $comment, User $user, string $channel): void
    {
        $notification = null;

        try {
            // Baris unik per komentar + penerima + channel mencegah pengiriman ganda.
            $notification = CommentNotification::firstOrCreate(
                [
                    'comment_id' => $comment->id,
                    'user_id' => $user->id,
                    'channel' => $channel,
                ],
                [
                    'status' => CommentNotification::STATUS_QUEUED,
                ]
            );

            if (! $notification->wasRecentlyCreated) {
                return;
            }

            SendCommentNotification::dispatch($comment->id, $user->id, $channel)
                ->onQueue(config('comment_notifications.queue', 'notifications'));
        } catch (\Throwable $e) {
            if ($notification) {
                try {
                    $notification->update([
                        'status' => CommentNotification::STATUS_FAILED,
                        'error' => Str::limit($e->getMessage(), 500),
                    ]);
                } catch (\Throwable $ignored) {
                    // Abaikan kegagalan pencatatan status agar komentar tetap tersimpan.
                }
            }

            $this->logError('Gagal mengantrekan notifikasi komentar.', $comment, $user, $channel, $e);
        }
    }

    protected function singleLine(?string $value, int $limit = 120): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');

        return Str::limit($clean, $limit);
    }

    protected function logError(string $message, Comment $comment, ?User $user = null, ?string $channel = null, ?\Throwable $e = null): void
    {
        Log::error($message, [
            'comment_id' => $comment->id,
            'user_id' => $user?->id,
            'channel' => $channel,
            'exception' => $e ? $e::class : null,
            'message' => $e ? $this->safeErrorMessage($e) : null,
        ]);
    }

    protected function safeErrorMessage(\Throwable $e): string
    {
        $message = $e->getMessage();
        $token = (string) config('services.fonnte.token');

        if ($token !== '' && strlen($token) >= 4) {
            $message = str_replace($token, '[redacted]', $message);
        }

        return Str::limit($message, 500);
    }
}

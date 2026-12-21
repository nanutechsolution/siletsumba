<?php

namespace App\Jobs;

use App\Models\Comment;
use App\Models\CommentNotification;
use App\Models\User;
use App\Services\CommentNotificationService;
use App\Services\FonnteService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

class SendCommentNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $timeout = 20;

    public function __construct(
        public int $commentId,
        public int $userId,
        public string $channel,
    ) {
    }

    public function handle(CommentNotificationService $notifications): void
    {
        $notification = CommentNotification::query()
            ->where('comment_id', $this->commentId)
            ->where('user_id', $this->userId)
            ->where('channel', $this->channel)
            ->first();

        if (! $notification) {
            return;
        }

        // Idempotensi: job yang terulang tidak mengirim ulang notifikasi yang sudah sukses.
        if ($this->wasAlreadySent($notification)) {
            return;
        }

        $comment = Comment::with('article')->find($this->commentId);
        if (! $comment || $comment->status !== 'pending') {
            $this->markSkipped($notification, 'Komentar tidak lagi menunggu moderasi.');

            return;
        }

        $user = User::find($this->userId);
        if (! $user || ! $user->is_active || ! $user->isModerator()) {
            $this->markSkipped($notification, 'Penerima bukan moderator aktif.');

            return;
        }

        try {
            if ($this->channel === CommentNotification::CHANNEL_WHATSAPP) {
                $this->sendWhatsApp($notifications, $comment, $user);
            } elseif ($this->channel === CommentNotification::CHANNEL_MAIL) {
                $this->sendMail($notifications, $comment, $user);
            } else {
                $this->markSkipped($notification, 'Channel notifikasi tidak dikenal.');

                return;
            }
        } catch (\Throwable $e) {
            $safeMessage = $this->safeErrorMessage($e);

            $notification->forceFill([
                'status' => CommentNotification::STATUS_FAILED,
                'error' => $safeMessage,
            ])->save();

            Log::error('Notifikasi komentar gagal dikirim.', [
                'comment_id' => $this->commentId,
                'user_id' => $this->userId,
                'channel' => $this->channel,
                'exception' => $e::class,
                'message' => $safeMessage,
            ]);

            // Lempar kembali agar queue melakukan retry sesuai backoff.
            throw $e;
        }

        $notification->forceFill([
            'status' => CommentNotification::STATUS_SENT,
            'sent_at' => now(),
            'error' => null,
        ])->save();

        Log::info('Notifikasi komentar terkirim.', [
            'comment_id' => $this->commentId,
            'user_id' => $this->userId,
            'channel' => $this->channel,
        ]);
    }

    public function failed(?\Throwable $e): void
    {
        Log::error('Notifikasi komentar gagal setelah semua percobaan.', [
            'comment_id' => $this->commentId,
            'user_id' => $this->userId,
            'channel' => $this->channel,
            'exception' => $e ? $e::class : null,
            'message' => $e ? $this->safeErrorMessage($e) : null,
        ]);
    }

    protected function wasAlreadySent(CommentNotification $notification): bool
    {
        return $notification->status === CommentNotification::STATUS_SENT
            || $notification->sent_at !== null;
    }

    protected function sendWhatsApp(CommentNotificationService $notifications, Comment $comment, User $user): void
    {
        if (! $notifications->whatsappConfigured()) {
            throw new RuntimeException('Integrasi WhatsApp/Fonnte belum dikonfigurasi.');
        }

        $phone = $notifications->phoneForRecipient($user);
        if (! $phone) {
            throw new RuntimeException('Nomor WhatsApp penerima tidak valid.');
        }

        $result = FonnteService::send($phone, $notifications->buildMessage($comment));

        if (! FonnteService::wasSuccessful($result)) {
            $reason = is_array($result)
                ? ($result['reason'] ?? $result['message'] ?? 'respons tidak sukses')
                : 'respons kosong';

            throw new RuntimeException('Fonnte gagal mengirim notifikasi: ' . Str::limit((string) $reason, 200));
        }
    }

    protected function sendMail(CommentNotificationService $notifications, Comment $comment, User $user): void
    {
        if (! $notifications->mailConfigured()) {
            throw new RuntimeException('Mailer belum dikonfigurasi.');
        }

        if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Alamat email penerima tidak valid.');
        }

        Mail::raw($notifications->buildMessage($comment), function ($message) use ($notifications, $comment, $user) {
            $message->to($user->email, $user->name)
                ->subject($notifications->buildSubject($comment));
        });
    }

    protected function markSkipped(CommentNotification $notification, string $reason): void
    {
        $notification->forceFill([
            'status' => CommentNotification::STATUS_SKIPPED,
            'error' => Str::limit($reason, 500),
        ])->save();

        Log::info('Notifikasi komentar dilewati.', [
            'comment_id' => $this->commentId,
            'user_id' => $this->userId,
            'channel' => $this->channel,
            'reason' => $reason,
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

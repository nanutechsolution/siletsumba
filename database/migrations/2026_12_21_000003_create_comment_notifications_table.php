<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel notifikasi komentar:
     * - channel "database" = notifikasi in-app per moderator (read/unread lewat read_at)
     * - channel "whatsapp" / "mail" = antrean notifikasi eksternal (status, sent_at, error)
     */
    public function up(): void
    {
        Schema::create('comment_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20)->default('database');
            $table->string('status', 20)->default('queued');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            // Satu notifikasi per komentar, per penerima, per channel (mencegah kirim ganda).
            $table->unique(['comment_id', 'user_id', 'channel']);
            $table->index(['user_id', 'channel', 'read_at']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_notifications');
    }
};

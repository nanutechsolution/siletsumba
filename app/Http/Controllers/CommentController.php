<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Comment;
use Illuminate\Support\Facades\RateLimiter;

class CommentController extends Controller
{
    protected $spamKeywords = [
        'website redesign',
        'SEO',
        'klik link',
        'gratis',
        'promo',
        'visit',
        'buy now'
    ];

    /**
     * Deteksi spam sebelum komentar disimpan ke database.
     */
    protected function detectSpam(string $name, string $body): bool
    {
        $text = trim($name) . "\n" . trim($body);

        // Tautan, domain, atau tag anchor di nama/isi komentar.
        if (preg_match('~(?:https?://|www\.)\S+~i', $text)) {
            return true;
        }
        if (preg_match('~<\s*a\b|\[/?url\b~i', $text)) {
            return true;
        }
        if (preg_match('~\b(?:[a-z0-9-]+\.)+(?:com|net|org|id|xyz|info|biz|me|ly|link|site|online|top|shop)\b(?:/\S*)?~i', $body)) {
            return true;
        }

        // Kata kunci promo/spam; cocokkan per kata utuh agar "seorang" tidak kena "SEO".
        foreach ($this->spamKeywords as $keyword) {
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($keyword, '/') . '(?![\p{L}\p{N}])/iu';
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'article_id' => 'required|exists:articles,id',
            'name'       => 'required|string|max:255',
            'email'      => 'required|email|max:255',
            'body'       => 'required|string',
        ]);

        // Rate limit: max 3 komentar per 1 menit per IP
        $key = 'comment:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->with('error', 'Terlalu banyak komentar, silakan coba lagi nanti.');
        }
        RateLimiter::hit($key, 60); // expire 60 detik

        // Komentar spam ditolak dan tidak disimpan ke database.
        if ($this->detectSpam($validated['name'], $validated['body'])) {
            return back()->with('error', 'Komentar Anda terdeteksi sebagai spam dan tidak dikirim.');
        }

        // Simpan komentar yang akan dimoderasi
        Comment::create([
            'article_id' => $validated['article_id'],
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'body'       => $validated['body'],
            'status'     => 'pending',
        ]);

        return back()->with('success', 'Komentar Anda berhasil dikirim dan menunggu moderasi.');
    }
}

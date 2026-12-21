<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiGeneration extends Model
{
    protected $fillable = [
        'user_id',
        'article_id',
        'type',
        'title',
        'prompt',
        'input',
        'output',
        'meta',
        'status',
        'applied_at',
    ];

    protected $casts = [
        'input' => 'array',
        'output' => 'array',
        'meta' => 'array',
        'applied_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function scopeForUser($query, User $user)
    {
        if ($user->hasAnyRole(['admin', 'editor', 'super-admin'])) {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }

    public function isApplied(): bool
    {
        return $this->status === 'applied' || $this->applied_at !== null;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'article_writer' => 'AI Article Writer',
            'editor_assistant' => 'AI Editor Assistant',
            'fact_check' => 'AI Fact-Checking',
            'seo_assistant' => 'AI SEO Assistant',
            'image_studio' => 'AI Image Studio',
            default => ucfirst(str_replace('_', ' ', (string) $this->type)),
        };
    }
}

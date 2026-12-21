<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Comment extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Komentar publik yang baru dikirim tidak dicatat agar log tidak penuh;
     * yang diaudit adalah perubahan status (moderasi) dan penghapusan oleh redaksi.
     */
    protected static $recordEvents = ['updated', 'deleted'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('comment')
            ->logOnly(['status', 'body', 'article_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'article_id',
        'name',
        'email',
        'body',
        'status'
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function notifications()
    {
        return $this->hasMany(CommentNotification::class);
    }
}

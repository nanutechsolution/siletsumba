<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'color',
    ];

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        // Lapisan pengaman terakhir di level model: kategori yang masih memiliki
        // artikel (termasuk soft delete) tidak boleh dihapus.
        static::deleting(function (Category $category) {
            if ($category->articles()->withTrashed()->exists()) {
                return false;
            }

            return true;
        });
    }
}

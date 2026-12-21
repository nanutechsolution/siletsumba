<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    /**
     * Role yang boleh mengelola seluruh artikel redaksi.
     */
    private const EDITORIAL_ROLES = ['admin', 'editor', 'super-admin'];

    private const STAFF_ROLES = ['admin', 'editor', 'super-admin', 'writer'];

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function view(User $user, Article $article): bool
    {
        return $this->isEditorial($user)
            || ($user->hasRole('writer') && $article->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function update(User $user, Article $article): bool
    {
        if ($this->isEditorial($user)) {
            return true;
        }

        // Writer hanya boleh mengubah draft miliknya sendiri.
        return $user->hasRole('writer')
            && $article->user_id === $user->id
            && $article->status === 'draft';
    }

    public function delete(User $user, Article $article): bool
    {
        if ($this->isEditorial($user)) {
            return true;
        }

        // Writer hanya boleh menghapus draft miliknya sendiri, bukan artikel terbit.
        return $user->hasRole('writer')
            && $article->user_id === $user->id
            && $article->status === 'draft';
    }

    /**
     * Terbitkan artikel (langsung atau terjadwal) — khusus redaksi.
     */
    public function publish(User $user, mixed $article = null): bool
    {
        return $this->isEditorial($user);
    }

    /**
     * Ubah status breaking news — khusus redaksi.
     */
    public function setBreaking(User $user, mixed $article = null): bool
    {
        return $this->isEditorial($user);
    }

    public function unpublish(User $user, Article $article): bool
    {
        return $this->isEditorial($user);
    }

    public function preview(User $user, Article $article): bool
    {
        return $this->isEditorial($user)
            || ($user->hasRole('writer') && $article->user_id === $user->id);
    }

    public function massDelete(User $user): bool
    {
        return $this->isEditorial($user);
    }

    private function isEditorial(User $user): bool
    {
        return $user->hasAnyRole(self::EDITORIAL_ROLES);
    }
}

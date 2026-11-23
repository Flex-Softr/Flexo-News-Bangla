<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;

/**
 * Who may do what with an article:
 *
 *   admin / editor : everything
 *   reporter       : create; view/edit ONLY own articles that are not yet published
 */
class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Article $article): bool
    {
        return $user->isNewsDesk() || $article->user_id === $user->id;
    }

    public function update(User $user, Article $article): bool
    {
        if ($user->isNewsDesk()) {
            return true;
        }

        return $article->user_id === $user->id && $article->status !== ArticleStatus::Published;
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->isNewsDesk();
    }
}

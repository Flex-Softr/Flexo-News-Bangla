<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/** Everyone on staff may upload and pick; reporters may only change or delete their own uploads. */
class MediaPolicy
{
    public function manage(User $user, Media $media): bool
    {
        return $user->isNewsDesk() || $media->user_id === $user->id;
    }
}

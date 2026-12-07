<?php

namespace App\Policies;

use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SavedSearchPolicy
{
    /**
     * Someone else's search is reported as not found rather than forbidden, so
     * the response doesn't reveal that it exists.
     */
    public function delete(User $user, SavedSearch $savedSearch): Response
    {
        return $user->id === $savedSearch->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

<?php

namespace App\Policies;

use App\Models\Deliverable;
use App\Models\User;

class DeliverablePolicy
{
    /**
     * Determine whether the user can view the deliverable.
     */
    public function view(User $user, Deliverable $deliverable): bool
    {
        return $this->download($user, $deliverable);
    }

    /**
     * Determine whether the user can download the protected deliverable.
     */
    public function download(User $user, Deliverable $deliverable): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $deliverable->loadMissing('book');

        return $deliverable->book !== null
            && $deliverable->book->user_id === $user->id
            && $deliverable->book->areDeliverablesReleased();
    }
}

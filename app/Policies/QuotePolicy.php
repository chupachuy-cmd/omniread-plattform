<?php

namespace App\Policies;

use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    public function view(User $user, Quote $quote): bool
    {
        $quote->loadMissing('order');

        return $user->isAdmin()
            || ($quote->order !== null && $quote->order->user_id === $user->id);
    }

    public function accept(User $user, Quote $quote): bool
    {
        return $this->view($user, $quote);
    }

    public function update(User $user, Quote $quote): bool
    {
        return $user->isAdmin();
    }
}

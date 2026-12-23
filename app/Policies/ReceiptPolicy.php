<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;

class ReceiptPolicy
{
    public function view(User $user, Receipt $receipt): bool
    {
        $receipt->loadMissing('payment.invoice.order');

        $order = $receipt->payment?->invoice?->order;

        return $user->isAdmin() || ($order !== null && $order->user_id === $user->id);
    }
}

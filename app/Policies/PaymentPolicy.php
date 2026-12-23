<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        $payment->loadMissing('invoice.order');

        $order = $payment->invoice?->order;

        return $user->isAdmin() || ($order !== null && $order->user_id === $user->id);
    }
}

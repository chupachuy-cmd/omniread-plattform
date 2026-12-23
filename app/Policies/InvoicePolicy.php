<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        $invoice->loadMissing('order');

        return $user->isAdmin()
            || ($invoice->order !== null && $invoice->order->user_id === $user->id);
    }

    public function download(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice);
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin();
    }
}

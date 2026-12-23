<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\Order;
use App\Models\User;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $this->download($user, $document);
    }

    public function download(User $user, Document $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($document->uploaded_by === $user->id) {
            return true;
        }

        $document->loadMissing('documentable');
        $subject = $document->documentable;

        if ($subject instanceof Order) {
            return $subject->user_id === $user->id && $document->client_visible;
        }

        return false;
    }

    public function review(User $user): bool
    {
        return $user->isAdmin();
    }
}

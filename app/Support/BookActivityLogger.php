<?php

namespace App\Support;

use App\Models\Book;
use App\Models\BookActivity;
use App\Models\User;

class BookActivityLogger
{
    /**
     * Record an append-only activity entry for a book.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(Book $book, ?User $actor, string $action, array $properties = []): BookActivity
    {
        return $book->activities()->create([
            'user_id' => $actor?->id,
            'action' => $action,
            'properties' => $properties,
        ]);
    }
}

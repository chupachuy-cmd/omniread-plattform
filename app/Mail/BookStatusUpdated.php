<?php

namespace App\Mail;

use App\Enums\BookStatus;
use App\Models\Book;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Book $book,
        public BookStatus $previousStatus,
        public BookStatus $currentStatus,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Actualización de tu proyecto «'.$this->book->title.'»',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.book-status-updated',
            with: [
                'book' => $this->book,
                'previousStatus' => $this->previousStatus,
                'currentStatus' => $this->currentStatus,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

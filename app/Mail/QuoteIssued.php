<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuoteIssued extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ?Quote $quote,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Cotización '.($this->quote?->number ?? '').' para «'.$this->order->book?->title.'»',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.quote-issued',
            with: [
                'order' => $this->order,
                'quote' => $this->quote,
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

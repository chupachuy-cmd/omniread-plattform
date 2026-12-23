<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentRecorded extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public Payment $payment,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pago registrado para «'.$this->order->book?->title.'»',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.payment-recorded',
            with: [
                'order' => $this->order,
                'payment' => $this->payment,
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

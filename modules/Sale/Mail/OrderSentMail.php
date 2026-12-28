<?php

namespace Modules\Sale\Mail;

use Barryvdh\DomPDF\PDF;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Sale\Models\Order;

class OrderSentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public PDF $pdf,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Order Confirmation {$this->order->reference} — {$this->order->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-sent',
            with: [
                'order' => $this->order,
            ],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => $this->pdf->output(),
                "{$this->order->reference}.pdf",
            )->withMime('application/pdf'),
        ];
    }
}
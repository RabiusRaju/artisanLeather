<?php
namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        $isPreorderRequest = $this->order->payment_method === 'pending_confirmation';

        return new Envelope(
            subject: ($isPreorderRequest ? 'Order Request Received' : 'Order Confirmed')
                . " – {$this->order->order_number} | Artisan Leather",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.orders.confirmed',
            with: ['order' => $this->order],
        );
    }
}

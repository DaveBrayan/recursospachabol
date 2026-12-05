<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PurchaseConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $fromAddress = 'notificaciones@pachabol.com',
        public string $fromName = 'Pachabol - Notificaciones',
        public string $perfilUrl = 'https://recursos.pachabol.com/mi-perfil'
    ) {
        $this->order->loadMissing('items');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->fromAddress, $this->fromName),
            subject: '✓ Compra Confirmada #' . $this->order->invoice_number . ' — Recursos Pachabol',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.purchase-confirmed',
        );
    }
}

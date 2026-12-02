<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** 訂單相關通知信的共用基底：子類別只需定義主旨與樣板 */
abstract class OrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('items');
    }

    abstract protected function subjectLine(): string;

    abstract protected function template(): string;

    public function envelope(): Envelope
    {
        return new Envelope(subject: '【' . config('app.name') . '】' . $this->subjectLine());
    }

    public function content(): Content
    {
        return new Content(markdown: $this->template(), with: [
            'orderUrl' => route('orders.show', $this->order),
        ]);
    }
}

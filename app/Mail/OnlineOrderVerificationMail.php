<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OnlineOrderVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $restaurantName,
        public readonly string $customerName,
        public readonly string $code,
        public readonly int $expiresMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->restaurantName} — verify your email",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.online-order-verification',
        );
    }
}

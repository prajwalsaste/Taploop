<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly int $ttlMinutes = 5,
        public readonly ?string $venueName = null,
    ) {}

    public function envelope(): Envelope
    {
        $brand = $this->venueName ? "{$this->venueName} · TapLoop" : 'TapLoop';

        return new Envelope(
            subject: "{$this->code} is your {$brand} loyalty login code",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-otp',
        );
    }
}

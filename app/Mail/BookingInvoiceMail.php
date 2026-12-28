<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking->loadMissing('space');
    }

    public function envelope(): Envelope
    {
        $isVerified = $this->booking->status === 'verified';
        $prefix = $isVerified
            ? 'E-Ticket & Konfirmasi Lunas'
            : 'Invoice Reservasi';

        return new Envelope(
            subject: "{$prefix} Urban Space [{$this->booking->booking_code}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-invoice',
        );
    }
}

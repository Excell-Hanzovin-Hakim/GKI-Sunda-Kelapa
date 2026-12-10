<?php

namespace App\Mail;

use App\Models\RoomBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewRoomBookingAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public RoomBooking $booking,
    ) {}

    public function envelope(): Envelope
    {
        $roomName = $this->booking->room?->name ?? 'Ruangan';

        return new Envelope(
            subject: "Peminjaman Ruangan Baru: {$roomName} ({$this->booking->formatted_date})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-room-booking-admin',
        );
    }
}

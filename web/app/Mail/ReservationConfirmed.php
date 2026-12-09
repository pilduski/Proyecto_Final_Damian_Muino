<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email de confirmación de una reserva. */
class ReservationConfirmed extends Mailable
{
    public function __construct(public Reservation $reservation) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('Reserva confirmada · %s a las %s',
                $this->reservation->reservation_date->format('d/m/Y'),
                $this->reservation->reservation_time),
            replyTo: [new Address((string) config('motocross.contact_email'), 'Motos para disfrutar')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reservation-confirmed',
            text: 'emails.reservation-confirmed-text',
        );
    }
}

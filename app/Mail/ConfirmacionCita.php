<?php

namespace App\Mail;

use App\Models\Cita;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConfirmacionCita extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Cita $cita
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirmación de tu cita médica',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.citas.confirmacion',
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

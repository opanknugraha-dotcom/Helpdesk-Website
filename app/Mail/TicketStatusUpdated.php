<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public $ticket) 
    {
        // NOTIFIKASI DIPINDAHKAN KE CONTROLLER
        // Agar tidak double notifikasi
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Update Status Tiket: [' . $this->ticket->code . '] ' . $this->ticket->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'admin.emails.ticket_status',
        );
    }
}
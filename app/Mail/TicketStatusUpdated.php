<?php

namespace App\Mail;

use App\Models\Notification;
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
        $this->saveNotification();
    }

    protected function saveNotification()
    {
        $statusLabels = [
            'pending' => 'Pending',
            'on_progress' => 'Sedang Diproses',
            'resolved' => 'Selesai',
            'rejected' => 'Ditolak'
        ];

        Notification::create([
            'user_id' => $this->ticket->user_id,
            'type' => 'ticket_status',
            'title' => 'Update Status Tiket #' . $this->ticket->code,
            'message' => 'Status tiket Anda telah diubah menjadi: ' . ($statusLabels[$this->ticket->status] ?? $this->ticket->status),
            'related_type' => 'App\Models\Ticket',
            'related_id' => $this->ticket->id,
        ]);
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
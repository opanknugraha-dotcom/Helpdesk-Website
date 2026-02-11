<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TicketReplyNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $ticket;
    public $reply;
    public $adminName;

    public function __construct($ticket, $reply, $adminName)
    {
        $this->ticket = $ticket;
        $this->reply = $reply;
        $this->adminName = $adminName;
    }

    public function build()
    {
        // Cek apakah view ini benar-benar ada di resources/views/admin/emails/ticket_reply.blade.php
        return $this->subject('Ada Balasan Baru untuk Tiket #' . $this->ticket->code)
                    ->view('admin.emails.ticket_reply');
    }
}
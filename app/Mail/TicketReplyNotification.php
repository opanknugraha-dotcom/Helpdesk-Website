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
        
        // NOTIFIKASI DIPINDAHKAN KE CONTROLLER
        // Agar tidak double notifikasi
    }

    public function build()
    {
        $email = $this->subject('Balasan Baru untuk Tiket #' . $this->ticket->code)
                    ->view('admin.emails.ticket_reply');

        // Attach files jika ada
        if ($this->reply->attachments && $this->reply->attachments->count() > 0) {
            foreach ($this->reply->attachments as $attachment) {
                $filePath = storage_path('app/public/' . $attachment->file_path);
                if (file_exists($filePath)) {
                    $email->attach($filePath, [
                        'as' => $attachment->file_name,
                        'mime' => $attachment->mime_type,
                    ]);
                }
            }
        }

        return $email;
    }
}
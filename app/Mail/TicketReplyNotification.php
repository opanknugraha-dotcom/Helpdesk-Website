<?php

namespace App\Mail;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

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
        
        // HANYA BUAT NOTIFIKASI JIKA ADMIN YANG BALAS
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->role === 'admin') {
            $this->saveNotification();
        }
    }

    protected function saveNotification()
    {
        // Ambil data attachments
        $attachmentData = [];
        if ($this->reply->attachments && $this->reply->attachments->count() > 0) {
            $attachmentData = $this->reply->attachments->map(function($attachment) {
                return [
                    'id' => $attachment->id,
                    'file_name' => $attachment->file_name,
                    'file_path' => $attachment->file_path,
                    'file_type' => $attachment->file_type,
                    'mime_type' => $attachment->mime_type,
                    'file_size' => $attachment->file_size,
                ];
            })->toArray();
        }

        // BUAT NOTIFIKASI KE USER (pemilik tiket)
        Notification::create([
            'user_id' => $this->ticket->user_id,
            'sender_id' => Auth::id(),
            'type' => 'ticket_reply',
            'title' => 'Balasan Baru untuk Tiket #' . $this->ticket->code,
            'message' => $this->reply->content,
            'attachments' => $attachmentData,
            'related_type' => 'App\Models\Ticket',
            'related_id' => $this->ticket->id,
        ]);
    }

    public function build()
    {
        $email = $this->subject('Ada Balasan Baru untuk Tiket #' . $this->ticket->code)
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
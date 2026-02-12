<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $title;
    public $notificationMessage;
    public $type;
    public $replyToEmail; // TAMBAHKAN
    public $replyToName;  // TAMBAHKAN

    public function __construct($title, $message, $type, $replyToEmail = null, $replyToName = null)
    {
        $this->title = $title;
        $this->notificationMessage = $message;
        $this->type = $type;
        $this->replyToEmail = $replyToEmail;
        $this->replyToName = $replyToName;
    }

    public function build()
    {
        $email = $this->subject('Notifikasi Admin - ' . $this->title)
                      ->view('admin.emails.admin_notification');

        // Set reply-to ke email user jika ada
        if ($this->replyToEmail) {
            $email->replyTo($this->replyToEmail, $this->replyToName ?? $this->replyToEmail);
        }

        return $email;
    }
}
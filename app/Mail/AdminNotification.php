<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $title;
    public $message;
    public $type;

    public function __construct($title, $message, $type)
    {
        $this->title = $title;
        $this->message = $message;
        $this->type = $type;
    }

    public function build()
    {
        return $this->subject('Notifikasi Admin - ' . $this->title)
                    ->view('admin.emails.admin_notification');
    }
}
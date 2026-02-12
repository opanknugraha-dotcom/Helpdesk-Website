<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserVerificationStatus extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public $user, public $status) 
    {
        // NOTIFIKASI DIPINDAHKAN KE CONTROLLER
        // Agar tidak double notifikasi
    }

    public function envelope(): Envelope
    {
        $subject = $this->status === 'approved' 
            ? 'Selamat! Akun Anda Telah Diverifikasi' 
            : 'Mohon Maaf, Registrasi Anda Ditolak';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'admin.emails.user_verification',
        );
    }
}
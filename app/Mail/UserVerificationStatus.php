<?php

namespace App\Mail;

use App\Models\Notification;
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
        $this->saveNotification();
    }

    protected function saveNotification()
    {
        $title = $this->status === 'approved' 
            ? 'Akun Anda Telah Diverifikasi' 
            : 'Registrasi Anda Ditolak';
            
        $message = $this->status === 'approved'
            ? 'Selamat! Akun Anda telah diverifikasi dan dapat digunakan untuk login.'
            : 'Mohon maaf, registrasi Anda tidak dapat disetujui saat ini.';

        Notification::create([
            'user_id' => $this->user->id,
            'type' => 'verification',
            'title' => $title,
            'message' => $message,
            'related_type' => 'App\Models\User',
            'related_id' => $this->user->id,
        ]);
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
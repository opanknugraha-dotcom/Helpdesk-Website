<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordChangedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $recipient; // 'user' or 'admin'

    public function __construct(User $user, string $recipient = 'user')
    {
        $this->user      = $user;
        $this->recipient = $recipient;
    }

    public function build(): static
    {
        $subject = $this->recipient === 'admin'
            ? 'Notifikasi: Password Pengguna Diubah - Svara Helpdesk'
            : 'Password Anda Berhasil Diubah - Svara Helpdesk';

        return $this
            ->subject($subject)
            ->view('emails.password_changed');
    }
}
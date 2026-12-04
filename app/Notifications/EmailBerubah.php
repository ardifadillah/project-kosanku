<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Dikirim ke alamat email LAMA sebagai peringatan setelah email akun
 * berhasil diganti.
 */
class EmailBerubah extends Notification
{
    public function __construct(
        public string $emailBaru
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Email Akun Kosanku Telah Diubah')
            ->greeting('Halo!')
            ->line('Email login akun Kosanku Anda baru saja diubah menjadi '.$this->emailBaru.'.')
            ->line('Jika Anda tidak melakukan perubahan ini, segera hubungi admin kos dan reset password Anda.');
    }
}

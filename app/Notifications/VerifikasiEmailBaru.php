<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Dikirim ke ALAMAT BARU untuk memastikan pemiliknya benar-benar ada
 * dan menyetujui perubahan email.
 */
class VerifikasiEmailBaru extends Notification
{
    public function __construct(
        public string $token,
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
        $url = route('akun.email.konfirmasi', [
            'token' => $this->token,
            'email' => $this->emailBaru,
        ]);

        return (new MailMessage)
            ->subject('Konfirmasi Perubahan Email Kosanku')
            ->greeting('Halo!')
            ->line('Kami menerima permintaan untuk menjadikan alamat ini sebagai email login akun Kosanku.')
            ->action('Konfirmasi Email Baru', $url)
            ->line('Setelah membuka link, masukkan password akun Anda untuk mengaktifkan email baru. Email login belum berubah sebelum langkah tersebut.')
            ->line('Link ini berlaku selama 15 menit dan hanya bisa dipakai sekali.')
            ->line('Jika Anda tidak merasa meminta perubahan ini, abaikan email ini.');
    }
}

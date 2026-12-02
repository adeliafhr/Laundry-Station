<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(24),
            [
                'user' => $notifiable->getKey(),
                'hash' => sha1(strtolower((string) $notifiable->getEmailForVerification())),
            ]
        );

        $roleLabel = match ($notifiable->role ?? 'customer') {
            'owner' => 'Owner',
            'cashier' => 'Pegawai / Kasir',
            default => 'Pelanggan',
        };

        return (new MailMessage)
            ->subject('Verifikasi Email Akun Anda - Laundry Station')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Terima kasih telah mendaftar atau memperbarui email pada akun ' . $roleLabel . ' Laundry Station.')
            ->line('Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda:')
            ->action('Verifikasi Email Sekarang', $verificationUrl)
            ->line('Link verifikasi ini berlaku selama 24 jam.')
            ->line('Jika Anda tidak merasa melakukan permintaan ini, Anda dapat mengabaikan email ini.');
    }
}

<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class EmployeeInvitationNotification extends Notification
{
    public function __construct(
        private readonly string $plainToken,
        private readonly ?string $invitedByName = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invitationUrl = URL::temporarySignedRoute(
            'employee.invitation.show',
            now()->addHours(72),
            [
                'user' => $notifiable->getKey(),
                'token' => $this->plainToken,
            ]
        );

        $inviter = $this->invitedByName ?: 'Owner Laundry Station';

        return (new MailMessage)
            ->subject('Undangan Aktivasi Akun Pegawai - Laundry Station')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line($inviter . ' telah membuat akun Pegawai (Kasir) untuk Anda di Laundry Station dengan username `' . $notifiable->username . '`.')
            ->line('Untuk mulai menggunakan akun dan dapat login, silakan buat password Anda dan verifikasi alamat email melalui tombol di bawah ini:')
            ->action('Buat Password & Verifikasi Email', $invitationUrl)
            ->line('Link undangan ini berlaku selama 72 jam.')
            ->line('Jika Anda merasa tidak terkait dengan undangan ini, abaikan saja email ini.');
    }
}

<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(
        public readonly string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expireMinutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Reset Password Akun - Laundry Station')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Kami menerima permintaan untuk mereset password akun Laundry Station Anda (username: `' . $notifiable->username . '`).')
            ->action('Reset Password', $resetUrl)
            ->line('Link reset password ini hanya berlaku selama ' . $expireMinutes . ' menit.')
            ->line('Jika Anda tidak meminta reset password, abaikan email ini dan password Anda tidak akan berubah.');
    }
}

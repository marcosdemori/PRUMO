<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Redefinição de senha — PRUMO')
            ->greeting('Olá, '.$notifiable->name.'.')
            ->line('Recebemos uma solicitação para redefinir a senha da sua conta no PRUMO.')
            ->action('Redefinir minha senha', $url)
            ->line("Este link expira em {$minutes} minutos.")
            ->line('Se você não solicitou a redefinição, nenhuma ação é necessária.')
            ->salutation('Equipe PRUMO');
    }
}

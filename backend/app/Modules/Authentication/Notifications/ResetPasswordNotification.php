<?php

namespace App\Modules\Authentication\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(private readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ["mail"];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(config("app.frontend_url"), "/") . "/reset-password?" . http_build_query([
            "token" => $this->token,
            "email" => $notifiable->email,
        ]);

        return (new MailMessage)
            ->subject("Recuperação de senha - AULIVEXA")
            ->greeting("Olá, {$notifiable->name}!")
            ->line("Recebemos um pedido para redefinir a senha da sua conta.")
            ->action("Redefinir senha", $url)
            ->line("Este link expira em " . config("auth.passwords.users.expire", 60) . " minutos.")
            ->line("Se não fez este pedido, ignore este email.");
    }
}

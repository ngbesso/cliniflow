<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Courriel envoyé à la création d'un compte : le lien permet à la
 * personne de choisir elle-même son mot de passe.
 */
final class SetPasswordNotification extends Notification
{
    public function __construct(private readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Bienvenue sur CliniFlow : définissez votre mot de passe')
            ->greeting("Bonjour {$notifiable->name},")
            ->line('Un compte CliniFlow vient d’être créé pour vous.')
            ->action('Définir mon mot de passe', $this->url($notifiable))
            ->line('Ce lien est valable 24 heures.')
            ->salutation('L’équipe CliniFlow');
    }

    public function url(User $notifiable): string
    {
        $query = http_build_query(['token' => $this->token, 'email' => $notifiable->email]);

        return rtrim((string) config('app.frontend_url'), '/')."/definir-mot-de-passe?{$query}";
    }
}

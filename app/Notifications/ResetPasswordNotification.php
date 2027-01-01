<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Localized password-reset email (Stage 7 i18n).
 *
 * Replaces the framework's English-only default. The recipient's stored
 * locale wins over the current request locale so the mail matches the
 * language the user chose for their account.
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = in_array($notifiable->locale ?? null, ['fr', 'ar', 'en'], true)
            ? $notifiable->locale
            : app()->getLocale();

        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $expire = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject(__('passwords.mail_subject', [], $locale))
            ->greeting(__('passwords.mail_greeting', ['name' => $notifiable->name ?? ''], $locale))
            ->line(__('passwords.mail_line', [], $locale))
            ->action(__('passwords.mail_action', [], $locale), $url)
            ->line(__('passwords.mail_expire', ['count' => $expire], $locale))
            ->line(__('passwords.mail_ignore', [], $locale))
            ->salutation(__('passwords.mail_salutation', [], $locale));
    }
}

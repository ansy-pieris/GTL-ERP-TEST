<?php

namespace App\Notifications;

use Filament\Auth\Notifications\ResetPassword;        // Filament's reset email (secure one-time link, sent via the queue)
use Illuminate\Notifications\Messages\MailMessage;    // builds the email

// The welcome email for new staff: same secure link as a password reset, different wording
class WelcomeInvitation extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        // CHANGED: how many minutes the invitation link stays valid (config/auth.php → passwords → invitations → expire)
        $minutes = config('auth.passwords.invitations.expire');

        return (new MailMessage)
            ->subject('Welcome to GlobalOne – set your password')
            ->greeting("Welcome, {$notifiable->name}!")
            ->line('An account has been created for you on GlobalOne, the Enterprise Resource & Operations Platform by Global Park.')
            ->line('Click the button below to choose your password and sign in.')
            ->action('Set your password', $this->url)
            ->line("This link expires in {$minutes} minutes. If it has expired, ask IT to send a new one.")
            ->salutation('GlobalOne IT');
    }
}
<?php

namespace App\Notifications;

use Filament\Auth\Notifications\ResetPassword;        // Filament's reset email (secure one-time link, sent via the queue)
use Illuminate\Notifications\Messages\MailMessage;    // builds the email

// The "reset your password" email for existing staff (sent when IT clicks "Send password link")
class PasswordResetLink extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        // How many minutes the reset link stays valid (set in config/auth.php → passwords → users → expire)
        $minutes = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Reset your GlobalOne password')
            ->greeting("Hello {$notifiable->name},")
            ->line('IT has sent you a link to reset your GlobalOne password, as requested.')
            ->action('Reset your password', $this->url)
            ->line("This link expires in {$minutes} minutes.")
            ->line('If you did not ask for this, please contact IT straight away.')
            ->salutation('GlobalOne IT');
    }
}
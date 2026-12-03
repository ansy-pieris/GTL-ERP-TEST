<?php

namespace App\Notifications;                                      // notifications live here

use App\Filament\Resources\Enquiries\EnquiryResource;             // to link to the enquiry's View page
use App\Models\Enquiry;                                           // the enquiry this is about
use App\Support\CustomerMatcher;                                  // the "possibly the same company" warning
use Filament\Actions\Action;                                      // the button inside the bell message
use Filament\Notifications\Notification as FilamentNotification;  // builds the bell message
use Filament\Support\Icons\Heroicon;                              // icon list
use Illuminate\Bus\Queueable;                                     // lets it go through the queue
use Illuminate\Contracts\Queue\ShouldQueue;                       // "send this in the background"
use Illuminate\Notifications\Messages\MailMessage;                // builds a neat email
use Illuminate\Notifications\Notification;                        // base class for notifications

// To MANAGERS when an online enquiry arrives: an email AND a message in the GlobalOne bell
class NewOnlineEnquiry extends Notification implements ShouldQueue
{
    use Queueable;                                                // sent in the background by the queue worker

    // Which enquiry this is about
    public function __construct(public Enquiry $enquiry) {}

    // How it's sent: email + the bell (stored in the notifications table)
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    // The enquiry's View page (used by both the email button and the bell)
    protected function url(): string
    {
        return EnquiryResource::getUrl('view', ['record' => $this->enquiry]);
    }

    // The email to the manager
    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->enquiry;
        $services = $e->serviceBlocks->pluck('service_name')->unique()->join(', ') ?: '—';   // e.g. "Warehouse rent, CFS"
        $warning = CustomerMatcher::warningFor($e);              // "Possibly the same as…" or nothing

        $mail = (new MailMessage)
            ->subject("New online enquiry {$e->enquiry_no}")
            ->line('A new enquiry came in through the online form and is waiting to be assigned.')
            ->line("**Company:** {$e->customer?->company_name}")    // the company
            ->line("**Contact:** {$e->contact?->name}")             // the person's name
            ->line('**Phone:** ' . ($e->contact?->phone ?: '—'))    // their phone ("—" if none)
            ->line('**Email:** ' . ($e->contact?->email ?: '—'))    // their email ("—" if none)
            ->line("**Services:** {$services}");                    // the services they asked for

        if ($warning) {
            $mail->line("⚠ {$warning}");                          // only when it might be an existing company
        }

        return $mail->action('Open and assign', $this->url());    // the green button
    }

    // The message in the GlobalOne bell
    public function toDatabase(object $notifiable): array
    {
        $e = $this->enquiry;
        $warning = CustomerMatcher::warningFor($e);

        return FilamentNotification::make()
            ->title("New online enquiry {$e->enquiry_no}")
            ->body("{$e->customer?->company_name} — waiting to be assigned" . ($warning ? ". ⚠ {$warning}" : ''))
            ->icon(Heroicon::OutlinedInboxArrowDown)
            ->iconColor('warning')                                 // yellow, so it stands out
            ->actions([
                Action::make('open')
                    ->label('Open and assign')
                    ->url($this->url())
                    ->markAsRead(),                               // clicking it marks the message as read
            ])
            ->getDatabaseMessage();                               // turns it into what the bell stores
    }
}
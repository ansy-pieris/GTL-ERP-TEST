<?php

namespace App\Notifications;                                      // notifications live here

use App\Filament\Resources\Enquiries\EnquiryResource;             // to link to the enquiry's View page
use App\Models\Enquiry;                                           // the enquiry this is about
use Filament\Actions\Action;                                      // the button inside the bell message
use Filament\Notifications\Notification as FilamentNotification;  // builds the bell message
use Filament\Support\Icons\Heroicon;                              // icon list
use Illuminate\Bus\Queueable;                                     // lets it go through the queue
use Illuminate\Contracts\Queue\ShouldQueue;                       // "send this in the background"
use Illuminate\Notifications\Messages\MailMessage;                // builds a neat email
use Illuminate\Notifications\Notification;                        // base class for notifications

// To a STAFF MEMBER when an enquiry is assigned to them: an email AND a message in the bell
class EnquiryAssigned extends Notification implements ShouldQueue
{
    use Queueable;                                                // sent in the background by the queue worker

    // Which enquiry, and who assigned it (e.g. "Peter")
    public function __construct(public Enquiry $enquiry, public ?string $assignedBy = null)
    {
        $this->afterCommit();                                     // only send once the save has fully finished
    }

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

    // "by Peter" — or nothing if we don't know who
    protected function byLine(): string
    {
        return $this->assignedBy ? " by {$this->assignedBy}" : '';
    }

    // The email to the staff member
    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->enquiry->loadMissing(['customer', 'contact', 'serviceBlocks']);   // the details, in one go
        $services = $e->serviceBlocks->pluck('service_name')->unique()->join(', ') ?: '—';   // e.g. "Warehouse rent, CFS"

        return (new MailMessage)
            ->subject("Enquiry {$e->enquiry_no} has been assigned to you")
            ->greeting("Hello {$notifiable->name},")                // "Hello Vini,"
            ->line("Enquiry **{$e->enquiry_no}** has been assigned to you{$this->byLine()}.")
            ->line("**Company:** {$e->customer?->company_name}")    // the company
            ->line("**Contact:** {$e->contact?->name}" . ($e->contact?->phone ? " · {$e->contact->phone}" : ''))   // name · phone
            ->line('**Received on:** ' . ($e->enquiry_date?->format('d M Y') ?? '—'))   // the day the customer asked
            ->line("**Services:** {$services}")                     // what they asked for
            ->action('Open enquiry', $this->url())                  // the green button
            ->salutation("Regards,\nGlobalOne");                    // signed by the system
    }

    // The message in the GlobalOne bell
    public function toDatabase(object $notifiable): array
    {
        $e = $this->enquiry->loadMissing('customer');             // the company name

        return FilamentNotification::make()
            ->title("{$e->enquiry_no} assigned to you")
            ->body("{$e->customer?->company_name} — assigned{$this->byLine()}")
            ->icon(Heroicon::OutlinedUserPlus)                    // person-with-plus icon
            ->iconColor('success')                                // green
            ->actions([
                Action::make('open')
                    ->label('Open')
                    ->url($this->url())                           // the enquiry's View page
                    ->markAsRead(),                               // clicking it marks the message as read
            ])
            ->getDatabaseMessage();                               // turns it into what the bell stores
    }
}
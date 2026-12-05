<?php

namespace App\Notifications;                                      // notifications live here

use App\Filament\Resources\Customers\CustomerResource;            // to link to the company's View page
use App\Models\Customer;                                          // the company this is about
use Filament\Actions\Action;                                      // the button inside the bell message
use Filament\Notifications\Notification as FilamentNotification;  // builds the bell message
use Filament\Support\Icons\Heroicon;                              // icon list
use Illuminate\Bus\Queueable;                                     // lets it go through the queue
use Illuminate\Contracts\Queue\ShouldQueue;                       // "send this in the background"
use Illuminate\Notifications\Messages\MailMessage;                // builds a neat email
use Illuminate\Notifications\Notification;                        // base class for notifications

// To a STAFF MEMBER when they become a company's account manager: an email AND a message in the bell
class AccountManagerAssigned extends Notification implements ShouldQueue
{
    use Queueable;                                                // sent in the background by the queue worker

    // Which company, and who set it (e.g. "Peter")
    public function __construct(public Customer $customer, public ?string $assignedBy = null)
    {
        $this->afterCommit();                                     // only send once the save has fully finished
    }

    // How it's sent: email + the bell (stored in the notifications table)
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    // The company's View page (used by both the email button and the bell)
    protected function url(): string
    {
        return CustomerResource::getUrl('view', ['record' => $this->customer]);
    }

    // "by Peter" — or nothing if we don't know who
    protected function byLine(): string
    {
        return $this->assignedBy ? " by {$this->assignedBy}" : '';
    }

    // The email to the staff member
    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->customer->loadMissing('primaryContact');      // the main (⭐) contact
        $contact = $c->primaryContact;                            // may be empty

        return (new MailMessage)
            ->subject("You are now the account manager for {$c->company_name}")
            ->greeting("Hello {$notifiable->name},")                // "Hello Vini,"
            ->line("You have been made the account manager for **{$c->company_name}** ({$c->customer_code}){$this->byLine()}.")
            ->line('**Status:** ' . (Customer::STATUSES[$c->status] ?? $c->status))   // Prospect / Customer / Inactive
            ->line('**Main contact:** ' . ($contact
                ? $contact->name . ($contact->phone ? " · {$contact->phone}" : '')   // name · phone
                : '—'))                                           // none yet
            ->line('You will look after this company and its future enquiries.')
            ->action('Open company', $this->url())                // the green button
            ->salutation("Regards,\nGlobalOne");                  // signed by the system
    }

    // The message in the GlobalOne bell
    public function toDatabase(object $notifiable): array
    {
        $c = $this->customer;                                     // the company

        return FilamentNotification::make()
            ->title("Account manager: {$c->company_name}")
            ->body("You are now the account manager ({$c->customer_code}) — set{$this->byLine()}")
            ->icon(Heroicon::OutlinedBuildingOffice2)             // building icon
            ->iconColor('success')                                // green
            ->actions([
                Action::make('open')
                    ->label('Open')
                    ->url($this->url())                           // the company's View page
                    ->markAsRead(),                               // clicking it marks the message as read
            ])
            ->getDatabaseMessage();                               // turns it into what the bell stores
    }
}
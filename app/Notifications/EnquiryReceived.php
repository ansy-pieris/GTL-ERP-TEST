<?php

namespace App\Notifications;                                      // notifications live here

use App\Models\Enquiry;                                           // the enquiry the email is about
use Illuminate\Bus\Queueable;                                     // lets it go through the queue
use Illuminate\Contracts\Queue\ShouldQueue;                       // "send this in the background"
use Illuminate\Notifications\Messages\MailMessage;                // builds a neat email
use Illuminate\Notifications\Notification;                        // base class for notifications

// The email to the CUSTOMER after they submit the online form: "We received your enquiry ENQ-…"
class EnquiryReceived extends Notification implements ShouldQueue
{
    use Queueable;                                                // sent in the background by the queue worker

    // Which enquiry this email is about
    public function __construct(public Enquiry $enquiry) {}

    // How it's sent: by email only
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    // The email itself
    public function toMail(object $notifiable): MailMessage
    {
        $no = $this->enquiry->enquiry_no;                         // e.g. ENQ-2026-0031
        $name = $this->enquiry->contact?->name;                   // e.g. Sunil

        return (new MailMessage)
            ->subject("We received your enquiry {$no}")
            ->greeting($name ? "Dear {$name}," : 'Hello,')
            ->line('Thank you for contacting Global Park. We have received your enquiry.')
            ->line("Your reference number is **{$no}**.")         // bold in the email
            ->line('Our team will contact you shortly. Please quote this number if you get in touch.')
            ->salutation("Regards,\nGlobal Park");
    }
}
<?php

namespace App\Notifications;                                      // notifications live here

use App\Models\Enquiry;                                           // the enquiry the email is about
use Illuminate\Bus\Queueable;                                     // lets it go through the queue
use Illuminate\Contracts\Queue\ShouldQueue;                       // "send this in the background"
use Illuminate\Notifications\Messages\MailMessage;                // builds a neat email
use Illuminate\Notifications\Notification;                        // base class for notifications

// The email to the CUSTOMER: "We received your enquiry ENQ-…" with a summary (online form AND staff-entered)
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
        $enquiry = $this->enquiry->loadMissing(['customer', 'contact']);   // CHANGED: the company and person, for the summary
        $blocks = $enquiry->serviceBlocks()                       // CHANGED: the services exactly as saved…
            ->with(['answers.options', 'cargoRows', 'activities'])   // …with their answers, cargo and activities (in one go)
            ->get();
        $name = $enquiry->contact?->name;                         // e.g. Sunil

        return (new MailMessage)
            ->subject("We received your enquiry {$enquiry->enquiry_no} – Global Transportation & Logistics")   // CHANGED: company name
            ->markdown('mail.enquiry-received', [                 // CHANGED: our email layout (resources/views/mail/enquiry-received.blade.php)
                'enquiry'  => $enquiry,                           // the enquiry
                'blocks'   => $blocks,                            // its services
                'greeting' => $name ? "Dear {$name}," : 'Hello,', // "Dear Sunil,"
            ]);
    }
}
<?php

namespace App\Filament\Resources\Enquiries\Pages;                 // where this page lives

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use App\Models\Contact;                                           // to add a new person
use App\Models\Customer;                                          // to add a new company
use App\Models\Enquiry;                                           // the enquiry being created
use App\Notifications\EnquiryReceived;                            // NEW: the customer's confirmation email
use App\Support\EnquiryBlocks;                                    // saves the service blocks
use Filament\Notifications\Notification as FilamentNotification;  // NEW: the on-screen message (renamed to avoid a clash)
use Filament\Resources\Pages\CreateRecord;                        // ready-made create page
use Illuminate\Database\Eloquent\Model;                           // return type of the saving code
use Illuminate\Support\Facades\DB;                                // all-or-nothing database work
use Illuminate\Support\Facades\Notification;                      // NEW: sends emails

// The "New enquiry" page — saves the company (if new), the person (if new), the enquiry and its blocks together
class CreateEnquiry extends CreateRecord
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    protected static bool $canCreateAnother = false;              // one at a time

    public ?int $presetCustomerId = null;                         // set when opened from inside a company (step 6d-2)

    // When the page opens: if a company was given in the address (?customer=5), fill it in and lock it
    public function mount(): void
    {
        parent::mount();                                          // Filament's normal start-up

        if ($id = request()->integer('customer')) {               // e.g. /admin/enquiries/create?customer=5
            $this->presetCustomerId = $id;                        // remember it (locks the company box)
            $this->form->fill([
                'company_mode'      => 'existing',                // an existing company
                'customer_id'       => $id,                       // this one
                'contact_mode'      => 'existing',                // pick a person
                'contact_id'        => Contact::where('customer_id', $id)->where('is_active', true)->where('is_primary', true)->value('id'),   // their ⭐ contact
                'enquiry_date'      => today(),                   // fill() clears defaults, so set today again
                'send_confirmation' => true,                      // NEW: …and switch the email back on
            ]);
        }
    }

    // The saving code: company (if new) → person (if new) → enquiry → blocks, all or nothing; then the email
    protected function handleRecordCreation(array $data): Model
    {
        $enquiry = DB::transaction(function () use ($data) {      // if anything fails, nothing is saved
            $user = auth()->user();                               // the staff member entering it

            // 1. The company
            if (($data['company_mode'] ?? 'existing') === 'new') {
                abort_unless($user->can('create', Customer::class), 403);   // must be allowed to create customers
                $customer = Customer::create($data['new_customer'] + [
                    'status'             => 'prospect',            // new companies start as Prospect
                    'account_manager_id' => $user->id,             // whoever brings the company in looks after it
                ]);                                               // CUS-… and LKR come from the model
                $customerId = $customer->id;
            } else {
                $customerId = $this->presetCustomerId ?? $data['customer_id'];   // the preset or picked company
            }

            // 2. The person
            if (($data['company_mode'] ?? null) === 'new' || ($data['contact_mode'] ?? 'existing') === 'new') {
                $contact = Contact::create($data['new_contact'] + [
                    'customer_id'  => $customerId,
                    'contact_type' => 'main',                      // the person who enquired
                    'is_active'    => true,
                ]);                                               // first contact becomes ⭐ automatically
                $contactId = $contact->id;
            } else {
                $contactId = $data['contact_id'];                 // the picked person
            }

            // 3. The enquiry (ENQ-…, creator and responsible come from the model)
            $enquiry = Enquiry::create([
                'customer_id'      => $customerId,
                'contact_id'       => $contactId,
                'channel'          => $data['channel'],
                'enquiry_date'     => $data['enquiry_date'] ?? null,   // the day the customer asked (empty → today)
                'remarks'          => $data['remarks'] ?? null,
                'attachments'      => $data['attachments'] ?? [],
                'attachment_names' => $data['attachment_names'] ?? [],
            ]);

            // 4. The service blocks (answers, cargo rows, activities — with copies of the wording)
            EnquiryBlocks::save($enquiry, $data['blocks'] ?? []);

            return $enquiry;
        });

        // 5. NEW: the confirmation email — only AFTER everything is saved, so an email problem can't undo the enquiry
        if (! empty($data['send_confirmation'])) {                // the switch was on
            $email = $enquiry->contact?->email;                   // the contact person's email (if any)
            if (filled($email)) {
                Notification::route('mail', $email)               // the customer isn't a user → send to their address
                    ->notify(new EnquiryReceived($enquiry));      // the summary email (sent by the queue)
            } else {
                FilamentNotification::make()                      // tell staff it wasn't sent
                    ->title('No confirmation email sent')
                    ->body('This contact person has no email address.')
                    ->warning()                                   // yellow
                    ->send();
            }
        }

        return $enquiry;                                          // Filament shows "created" and goes back to the list
    }

    // The green message after Create — shows the new number
    protected function getCreatedNotificationTitle(): ?string
    {
        return "Enquiry {$this->getRecord()->enquiry_no} created";
    }

    // After Create, go back to the enquiries list (matches the system-wide setting)
    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl();                           // the list page
    }
}
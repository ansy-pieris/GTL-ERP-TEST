<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use App\Models\Contact;                                           // to add a new person
use App\Models\Customer;                                          // to add a new company
use App\Models\Enquiry;                                           // the enquiry being created
use App\Support\EnquiryBlocks;                                    // saves the service blocks
use Filament\Resources\Pages\CreateRecord;                        // ready-made create page
use Illuminate\Database\Eloquent\Model;                           // return type of the saving code
use Illuminate\Support\Facades\DB;                                // all-or-nothing database work

// The "New enquiry" page — saves the company (if new), the person (if new), the enquiry and its blocks together
class CreateEnquiry extends CreateRecord
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    protected static bool $canCreateAnother = false;              // one at a time, then straight to the enquiry

    public ?int $presetCustomerId = null;                         // set when opened from inside a company (step 6d-2)

    // When the page opens: if a company was given in the address (?customer=5), fill it in and lock it
    public function mount(): void
    {
        parent::mount();                                          // Filament's normal start-up

        if ($id = request()->integer('customer')) {               // e.g. /admin/enquiries/create?customer=5
            $this->presetCustomerId = $id;
            $this->form->fill([
                'company_mode' => 'existing',
                'customer_id'  => $id,
                'contact_mode' => 'existing',
                'contact_id'   => Contact::where('customer_id', $id)->where('is_active', true)->where('is_primary', true)->value('id'),
            ]);
        }
    }

    // The saving code: company (if new) → person (if new) → enquiry → blocks, all or nothing
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {          // if anything fails, nothing is saved
            $user = auth()->user();

            // 1. The company
            if (($data['company_mode'] ?? 'existing') === 'new') {
                abort_unless($user->can('create', Customer::class), 403);   // must be allowed to create customers
                $customer = Customer::create($data['new_customer'] + [
                    'status'             => 'prospect',            // new companies start as Prospect
                    'account_manager_id' => $user->id,             // whoever brings the company in looks after it
                ]);                                               // CUS-… and LKR come from the model
                $customerId = $customer->id;
            } else {
                $customerId = $this->presetCustomerId ?? $data['customer_id'];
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
                $contactId = $data['contact_id'];
            }

            // 3. The enquiry (ENQ-…, creator and responsible come from the model)
            $enquiry = Enquiry::create([
                'customer_id'      => $customerId,
                'contact_id'       => $contactId,
                'channel'          => $data['channel'],
                'remarks'          => $data['remarks'] ?? null,
                'attachments'      => $data['attachments'] ?? [],
                'attachment_names' => $data['attachment_names'] ?? [],
            ]);

            // 4. The service blocks (answers, cargo rows, activities — with copies of the wording)
            EnquiryBlocks::save($enquiry, $data['blocks'] ?? []);

            return $enquiry;
        });
    }

    // The green message after Create — shows the new number
    protected function getCreatedNotificationTitle(): ?string
    {
        return "Enquiry {$this->getRecord()->enquiry_no} created";
    }

    // CHANGED: after Create, open the View page so you see the finished enquiry
    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl('view');
    }
}
<?php

namespace App\Policies;                                   // where this class lives

use App\Models\Contact;                                   // the contact being checked
use App\Models\Enquiry;                                   // NEW: to check if they sent any enquiry
use App\Models\User;                                      // the logged-in user

// Who can see / add / edit / delete contacts — follows the customer permissions
class ContactPolicy
{
    // See the Contacts tab
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view');
    }

    // Open one contact
    public function view(User $user, Contact $contact): bool
    {
        return $user->can('customers.view');
    }

    // Add a contact (changing a company's people = editing the customer)
    public function create(User $user): bool
    {
        return $user->can('customers.edit');
    }

    // Edit a contact
    public function update(User $user, Contact $contact): bool
    {
        return $user->can('customers.edit');
    }

    // Delete — only with customers.delete (Super Admin), AND only if they never sent an enquiry
    public function delete(User $user, Contact $contact): bool
    {
        return $user->can('customers.delete')
            && ! Enquiry::where('contact_id', $contact->id)->exists();   // CHANGED: keep people who sent enquiries
    }

    // Delete many at once — never
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
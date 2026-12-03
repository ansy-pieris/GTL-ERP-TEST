<?php

namespace App\Policies;                                   // where this class lives

use App\Models\Enquiry;                                   // the enquiry being checked
use App\Models\User;                                      // the logged-in user

// Who can see / create / edit / assign / delete enquiries
class EnquiryPolicy
{
    // See the Enquiries screen
    public function viewAny(User $user): bool
    {
        return $user->can('enquiries.view_own') || $user->can('enquiries.view_all');
    }

    // Open one enquiry: everyone with view_all; view_own → their own, or an Unassigned one (read-only)
    public function view(User $user, Enquiry $enquiry): bool
    {
        if ($user->can('enquiries.view_all')) return true;
        return $user->can('enquiries.view_own')
            && ($enquiry->responsible_id === $user->id || $enquiry->responsible_id === null);
    }

    // Create a new enquiry
    public function create(User $user): bool
    {
        return $user->can('enquiries.create');
    }

    // Edit: never once locked (Quoted onwards); otherwise the responsible person, or a manager
    public function update(User $user, Enquiry $enquiry): bool
    {
        if ($enquiry->isLocked()) return false;                    // changes go through a revision (step 8)
        if ($user->can('enquiries.assign')) return true;           // managers can edit any open enquiry
        return $user->can('enquiries.edit') && $enquiry->responsible_id === $user->id;  // the responsible person
    }

    // Assign / change the responsible person — managers only (used in step 6d)
    public function assign(User $user, Enquiry $enquiry): bool
    {
        return $user->can('enquiries.assign');
    }

    // Delete — only with enquiries.delete (Super Admin), for test data and mistakes
    public function delete(User $user, Enquiry $enquiry): bool
    {
        return $user->can('enquiries.delete');
    }

    // Delete many at once — never
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
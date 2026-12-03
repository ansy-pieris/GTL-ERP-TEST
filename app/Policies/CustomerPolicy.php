<?php

namespace App\Policies;                                   // where this class lives

use App\Models\Customer;                                  // the customer being checked
use App\Models\User;                                      // the logged-in user

// Who can see / create / edit / delete customers
class CustomerPolicy
{
    // See the Customers list
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view');
    }

    // Open one customer
    public function view(User $user, Customer $customer): bool
    {
        return $user->can('customers.view');
    }

    // Create a new customer (used by the New enquiry form from step 6)
    public function create(User $user): bool
    {
        return $user->can('customers.create');
    }

    // Edit a customer
    public function update(User $user, Customer $customer): bool
    {
        return $user->can('customers.edit');
    }

    // CHANGED: delete — only with customers.delete (Super Admin), for test data and real mistakes
    public function delete(User $user, Customer $customer): bool
    {
        return $user->can('customers.delete');
    }

    // Delete many at once — never (one at a time, on purpose)
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
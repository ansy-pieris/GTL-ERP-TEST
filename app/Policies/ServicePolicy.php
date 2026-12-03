<?php

namespace App\Policies;

use App\Models\User;                          // the logged-in staff member

// Rules for the Services list: uses the shared Master Data rules with the "services" prefix
class ServicePolicy extends MasterDataPolicy
{
    protected string $prefix = 'services';

    // Open Services: anyone who can view or manage services, OR view or manage activities (activities live inside each service)
    public function viewAny(User $user): bool
    {
        return parent::viewAny($user)
            || $user->can('activities.view')
            || $user->can('activities.manage');
    }
}
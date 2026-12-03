<?php

namespace App\Policies;                                   // where this class lives

use App\Models\EnquiryActivity;                           // NEW: to check if the activity was ever used
use App\Models\User;                                      // the logged-in user
use Illuminate\Database\Eloquent\Model;                   // the activity being checked

// Who can view / change / delete service activities
class ServiceActivityPolicy extends MasterDataPolicy      // create / edit / reorder rules come from here
{
    protected string $prefix = 'activities';              // checks activities.view / activities.manage

    // See the Activities tab — also allowed for people who can see / manage services
    public function viewAny(User $user): bool
    {
        return parent::viewAny($user)
            || $user->can('services.view')
            || $user->can('services.manage');
    }

    // NEW: real delete — only with master_data.delete (Super Admin), AND only if no enquiry ticked this activity
    public function delete(User $user, ?Model $record = null): bool
    {
        if (! $user->can('master_data.delete')) return false;
        return $record === null
            || ! EnquiryActivity::where('service_activity_id', $record->getKey())->exists();
    }
}
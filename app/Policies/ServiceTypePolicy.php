<?php

namespace App\Policies;                                   // where this class lives

use App\Models\EnquiryService;                            // NEW: to check if the type was ever used
use App\Models\User;                                      // the logged-in user
use Illuminate\Database\Eloquent\Model;                   // the type being checked

// Who can view / change / delete a service's types
class ServiceTypePolicy extends MasterDataPolicy          // view / create / edit / reorder rules come from here
{
    protected string $prefix = 'services';                // checks services.view / services.manage

    // NEW: real delete — only with master_data.delete (Super Admin), AND only if no enquiry used this type
    public function delete(User $user, ?Model $record = null): bool
    {
        if (! $user->can('master_data.delete')) return false;
        return $record === null
            || ! EnquiryService::where('service_type_id', $record->getKey())->exists();
    }
}
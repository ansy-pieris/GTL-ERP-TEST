<?php

namespace App\Policies;                                   // where this class lives

use App\Models\EnquiryCargoRow;                           // NEW: to check if the packaging was ever used
use App\Models\User;                                      // the logged-in user
use Illuminate\Database\Eloquent\Model;                   // the packaging being checked

// Who can view / change / delete a service's packaging list
class PackagingTypePolicy extends MasterDataPolicy        // view / create / edit / reorder rules come from here
{
    protected string $prefix = 'services';                // checks services.view / services.manage

    // Real delete — only with master_data.delete (Super Admin), AND only if never used in an enquiry
    public function delete(User $user, ?Model $record = null): bool
    {
        if (! $user->can('master_data.delete')) return false;
        return $record === null                           // CHANGED: block if any cargo row used it
            || ! EnquiryCargoRow::where('packaging_type_id', $record->getKey())->exists();
    }
}
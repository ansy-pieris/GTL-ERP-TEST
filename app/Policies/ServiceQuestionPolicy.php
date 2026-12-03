<?php

namespace App\Policies;                                   // where this class lives

use App\Models\EnquiryAnswer;                             // NEW: to check if the question was ever used
use App\Models\User;                                      // the logged-in user
use Illuminate\Database\Eloquent\Model;                   // the question being checked

// Who can view / change / delete enquiry form questions
class ServiceQuestionPolicy extends MasterDataPolicy      // view / create / edit / reorder rules come from here
{
    protected string $prefix = 'services';                // checks services.view / services.manage

    // Real delete — only with master_data.delete (Super Admin), AND only if never used in an enquiry
    public function delete(User $user, ?Model $record = null): bool
    {
        if (! $user->can('master_data.delete')) return false;
        return $record === null                           // CHANGED: block if any enquiry answered it
            || ! EnquiryAnswer::where('service_question_id', $record->getKey())->exists();
    }
}
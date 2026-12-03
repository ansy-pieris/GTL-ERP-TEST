<?php

namespace App\Policies;                                   // where this class lives

// Who can view / change the options of an enquiry form question
class QuestionOptionPolicy extends MasterDataPolicy       // reuses the rules we already wrote
{
    protected string $prefix = 'services';                // checks services.view / services.manage
}
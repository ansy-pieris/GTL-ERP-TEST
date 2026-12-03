<?php

namespace App\Policies;                                   // where this class lives

// Who can view / change the currencies list
class CurrencyPolicy extends MasterDataPolicy             // reuses the rules we already wrote
{
    protected string $prefix = 'currencies';              // checks currencies.view / currencies.manage
}
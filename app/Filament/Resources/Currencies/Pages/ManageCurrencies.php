<?php

namespace App\Filament\Resources\Currencies\Pages;

use App\Filament\Resources\Currencies\CurrencyResource;           // the resource this page belongs to
use Filament\Actions\CreateAction;                                // "Add currency" button
use Filament\Resources\Pages\ManageRecords;                       // ready-made "list with pop-ups" page

// The single Currencies page
class ManageCurrencies extends ManageRecords
{
    protected static string $resource = CurrencyResource::class;  // belongs to the Currencies screen

    // Button at the top of the page
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add currency'),          // only shown to users with currencies.manage
        ];
    }
}
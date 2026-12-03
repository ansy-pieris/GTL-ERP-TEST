<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;            // the resource this page belongs to
use App\Models\Customer;                                          // type hint for the delete
use Filament\Actions\DeleteAction;                                // ready-made delete button
use Filament\Actions\ViewAction;                                  // "View" button
use Filament\Resources\Pages\EditRecord;                          // ready-made edit page
use Illuminate\Support\Facades\DB;                                // all-or-nothing database work

// The "Edit customer" page
class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;  // belongs to the Customers screen

    // Buttons at the top
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),                                   // back to the customer's View page
            DeleteAction::make()                                  // only shown if the policy allows (customers.delete = Super Admin)
                ->label('Delete customer')
                ->modalHeading('Delete this customer?')
                ->modalDescription('This permanently deletes the company, ALL its enquiries (with their services and files) and all its contacts. Use it only for test data or real mistakes. To stop doing business with a customer, set the status to Inactive instead.')
                ->using(fn (Customer $record): bool => DB::transaction(function () use ($record) {   // all or nothing
                    $record->enquiries()->get()->each->delete();  // CHANGED: 1. enquiries first (each one removes its own files)
                    $record->contacts()->get()->each->delete();   // 2. then the contacts
                    return $record->delete();                     // 3. then the company
                })),
        ];
    }
}
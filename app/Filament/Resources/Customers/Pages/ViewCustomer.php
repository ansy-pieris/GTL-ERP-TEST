<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;            // the resource this page belongs to
use App\Filament\Resources\Enquiries\EnquiryResource;             // NEW: to open the New enquiry page
use App\Models\Customer;                                          // NEW: the company on this page
use App\Models\Enquiry;                                           // NEW: to check "can create enquiries"
use Filament\Actions\Action;                                      // NEW: a custom button
use Filament\Actions\EditAction;                                  // "Edit" button
use Filament\Resources\Pages\ViewRecord;                          // ready-made view page
use Filament\Support\Icons\Heroicon;                              // NEW: icon list

// A customer's View page — details on top, Contacts and Enquiries tabs below
class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;  // belongs to the Customers screen

    // Buttons at the top of the page
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newEnquiry')                            // NEW: an enquiry for THIS company (filled in and locked)
                ->label('New enquiry')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn (Customer $record) => EnquiryResource::getUrl('create') . '?customer=' . $record->id)
                ->visible(fn () => auth()->user()->can('create', Enquiry::class)),    // only with enquiries.create
            EditAction::make(),                                   // only shown to users with customers.edit
        ];
    }
}
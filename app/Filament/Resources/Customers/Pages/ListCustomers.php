<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;            // the resource this page belongs to
use App\Filament\Resources\Enquiries\EnquiryResource;             // NEW: to open the New enquiry page
use App\Models\Customer;                                          // used to count each tab
use App\Models\Enquiry;                                           // NEW: to check "can create enquiries"
use Filament\Actions\Action;                                      // NEW: a custom button
use Filament\Resources\Pages\ListRecords;                         // ready-made list page
use Filament\Schemas\Components\Tabs\Tab;                         // one tab above the list
use Filament\Support\Icons\Heroicon;                              // NEW: icon list
use Illuminate\Database\Eloquent\Builder;                         // used to filter each tab

// The customers list page — "New enquiry" here can pick an existing company or add a new one
class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;  // belongs to the Customers screen

    // NEW: button at the top of the page
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newEnquiry')
                ->label('New enquiry')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn () => EnquiryResource::getUrl('create'))                     // the search-or-add-new form
                ->visible(fn () => auth()->user()->can('create', Enquiry::class)),    // only with enquiries.create
        ];
    }

    // The tabs above the list, each with a count
    public function getTabs(): array
    {
        return [
            'prospects' => Tab::make('Prospects')                 // enquired, not confirmed yet
                ->badge(fn () => Customer::where('status', 'prospect')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'prospect')),
            'customers' => Tab::make('Customers')                 // confirmed
                ->badge(fn () => Customer::where('status', 'customer')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'customer')),
            'inactive' => Tab::make('Inactive')                   // no longer doing business
                ->badge(fn () => Customer::where('status', 'inactive')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inactive')),
            'all' => Tab::make('All'),                            // everything
        ];
    }

    // Open on the Prospects tab
    public function getDefaultActiveTab(): string|int|null
    {
        return 'prospects';
    }
}
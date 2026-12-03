<?php

namespace App\Filament\Resources\Customers;                       // where this class lives

use App\Filament\Resources\Customers\Pages\EditCustomer;          // "Edit customer" page
use App\Filament\Resources\Customers\Pages\ListCustomers;         // the customers list
use App\Filament\Resources\Customers\Pages\ViewCustomer;          // the view page (tabs go here)
use App\Filament\Resources\Customers\RelationManagers\ContactsRelationManager;   // Contacts tab
use App\Filament\Resources\Customers\RelationManagers\EnquiriesRelationManager;  // NEW: Enquiries tab
use App\Filament\Resources\Customers\Schemas\CustomerForm;        // the form boxes
use App\Filament\Resources\Customers\Tables\CustomersTable;       // the list columns and filters
use App\Models\Customer;                                          // the model this resource manages
use BackedEnum;                                                   // type used by the icon property
use Filament\Resources\Resource;                                  // base resource class
use Filament\Schemas\Schema;                                      // form container
use Filament\Support\Icons\Heroicon;                              // icon list
use Filament\Tables\Table;                                        // table container
use UnitEnum;                                                     // type used by the group property

// Marketing → Customers (companies are created through New enquiry, not here)
class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;            // manages the customers table

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2; // sidebar icon

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';  // sidebar group

    protected static ?int $navigationSort = 1;                    // first in the Marketing group

    protected static ?string $recordTitleAttribute = 'company_name';  // name used in titles and the top search box

    // Form comes from CustomerForm
    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    // Table comes from CustomersTable
    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    // Tabs under a customer — each name matches its relationship
    public static function getRelations(): array
    {
        return [
            'contacts' => ContactsRelationManager::class,          // 1st tab: Contacts
            'enquiries' => EnquiriesRelationManager::class,        // NEW 2nd tab: Enquiries
        ];
    }

    // The pages and their addresses (no "create" page — companies come from New enquiry)
    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),                 // /admin/customers
            'view' => ViewCustomer::route('/{record}'),           // /admin/customers/1
            'edit' => EditCustomer::route('/{record}/edit'),      // /admin/customers/1/edit
        ];
    }
}
<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;                                          // STATUSES list
use Filament\Actions\EditAction;                                  // "Edit" button on each row
use Filament\Actions\ViewAction;                                  // "View" button on each row
use Filament\Tables\Columns\IconColumn;                           // tick / cross column
use Filament\Tables\Columns\TextColumn;                           // text column
use Filament\Tables\Filters\Filter;                               // simple on/off filter
use Filament\Tables\Filters\SelectFilter;                         // dropdown filter
use Filament\Tables\Table;                                        // the table itself
use Illuminate\Database\Eloquent\Builder;                         // used by the filters

// The customers list: columns, filters and row buttons
class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')                   // newest first
            ->columns([
                TextColumn::make('customer_code')
                    ->label('Code')
                    ->searchable()                                // search box finds by code
                    ->sortable(),                                 // click the header to sort
                TextColumn::make('company_name')
                    ->label('Company')
                    ->searchable()                                // search box finds by name
                    ->sortable(),
                TextColumn::make('contacts_count')                // how many contacts
                    ->label('Contacts')
                    ->counts('contacts')                          // counted in one go for the whole list (fast)
                    ->sortable(),
                TextColumn::make('enquiries_count')               // NEW: how many enquiries
                    ->label('Enquiries')
                    ->counts('enquiries')                         // counted in one go for the whole list (fast)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()                                     // coloured pill
                    ->formatStateUsing(fn (string $state) => Customer::STATUSES[$state] ?? $state)   // friendly name
                    ->color(fn (string $state) => match ($state) {
                        'prospect' => 'warning',                  // yellow
                        'customer' => 'success',                  // green
                        default    => 'gray',                     // inactive
                    }),
                TextColumn::make('accountManager.name')
                    ->label('Account manager')
                    ->placeholder('Unassigned'),                  // shown when empty
                TextColumn::make('billingCurrency.code')
                    ->label('Currency'),                          // LKR, USD…
                IconColumn::make('is_intercompany')
                    ->label('Intercompany')
                    ->boolean(),                                  // tick or cross
                TextColumn::make('created_at')
                    ->label('Added')
                    ->date()                                      // date only
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Customer::STATUSES),                // Prospect / Customer / Inactive
                SelectFilter::make('account_manager_id')
                    ->label('Account manager')
                    ->relationship('accountManager', 'name'),     // pick a person
                Filter::make('mine')
                    ->label('My customers')                       // only customers I look after
                    ->toggle()                                    // on/off switch
                    ->query(fn (Builder $query) => $query->where('account_manager_id', auth()->id())),
            ])
            ->recordActions([
                ViewAction::make(),                               // open the customer
                EditAction::make(),                               // edit the customer
            ]);
    }
}
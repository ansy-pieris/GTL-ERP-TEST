<?php

namespace App\Filament\Resources\Enquiries\Tables;                // where this class lives

use App\Models\Enquiry;                                           // CHANNELS and STATUSES lists
use Filament\Actions\EditAction;                                  // "Edit" button on each row
use Filament\Actions\ViewAction;                                  // "View" button on each row
use Filament\Tables\Columns\TextColumn;                           // text column
use Filament\Tables\Filters\SelectFilter;                         // dropdown filter
use Filament\Tables\Table;                                        // the table itself
use Illuminate\Database\Eloquent\Builder;                         // used to load related data

// The enquiries list: columns, filters and row buttons
class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'contact', 'responsible']))  // load in one go (faster)
            ->defaultSort('enquiry_date', 'desc')                 // CHANGED: newest enquiry date first
            ->columns([
                TextColumn::make('enquiry_no')
                    ->label('Enquiry')
                    ->searchable()                                // search box finds by number
                    ->sortable(),                                 // click the header to sort
                TextColumn::make('customer.company_name')
                    ->label('Customer')
                    ->description(fn (Enquiry $record) => $record->customer?->customer_code)  // CUS-0001 underneath
                    ->searchable(),                               // search box finds by company name
                TextColumn::make('contact.name')
                    ->label('Contact')
                    ->placeholder('—'),                           // shown when empty
                TextColumn::make('channel')
                    ->label('Channel')
                    ->badge()                                     // grey pill
                    ->color('gray')
                    ->formatStateUsing(fn (string $state) => Enquiry::CHANNELS[$state] ?? $state),  // friendly name
                TextColumn::make('responsible.name')
                    ->label('Responsible')
                    ->placeholder('Unassigned')                   // shown when nobody is responsible
                    ->color(fn (Enquiry $record) => $record->responsible_id ? null : 'danger'),     // stands out when Unassigned
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()                                     // coloured pill
                    ->formatStateUsing(fn (string $state) => Enquiry::STATUSES[$state] ?? $state)   // friendly name
                    ->color(fn (string $state) => match ($state) {
                        'new'       => 'info',                    // blue
                        'quoted'    => 'primary',                 // GlobalOne green-ish accent
                        'follow_up' => 'warning',                 // yellow
                        'won'       => 'success',                 // green
                        'lost'      => 'danger',                  // red
                        default     => 'gray',                    // evaluation
                    }),
                TextColumn::make('enquiry_date')                  // CHANGED: the day the customer actually asked
                    ->label('Received')
                    ->date('d M Y')                               // e.g. 20 Nov 2026
                    ->sortable(),                                 // click the header to sort
                TextColumn::make('created_at')                    // NEW: when it was typed into the system
                    ->label('Entered on')
                    ->dateTime('d M Y, H:i')                      // e.g. 01 Dec 2026, 14:05
                    ->sortable()                                  // click the header to sort
                    ->toggleable(isToggledHiddenByDefault: true), // hidden until switched on from the column menu
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Enquiry::STATUSES),                 // pick a status
                SelectFilter::make('channel')
                    ->label('Channel')
                    ->options(Enquiry::CHANNELS),                 // pick a channel
                SelectFilter::make('responsible_id')
                    ->label('Responsible')
                    ->relationship('responsible', 'name'),        // pick a person
            ])
            ->recordActions([
                ViewAction::make(),                               // open the View page
                EditAction::make(),                               // only shown where the policy allows
            ])
            ->emptyStateHeading('No enquiries yet')               // shown when the list is empty
            ->emptyStateDescription('New enquiries will appear here.');
    }
}
<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Models\Enquiry;                                           // CHANNELS and STATUSES lists
use Filament\Actions\EditAction;                                  // "Edit" button on each row
use Filament\Actions\ViewAction;                                  // NEW: "View" button on each row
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
            ->defaultSort('created_at', 'desc')                   // newest first
            ->columns([
                TextColumn::make('enquiry_no')
                    ->label('Enquiry')
                    ->searchable()                                // search box finds by number
                    ->sortable(),
                TextColumn::make('customer.company_name')
                    ->label('Customer')
                    ->description(fn (Enquiry $record) => $record->customer?->customer_code)  // CUS-0001 underneath
                    ->searchable(),                               // search box finds by company name
                TextColumn::make('contact.name')
                    ->label('Contact')
                    ->placeholder('—'),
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
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime('d M Y, H:i')                      // e.g. 29 Nov 2026, 14:05
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Enquiry::STATUSES),
                SelectFilter::make('channel')
                    ->label('Channel')
                    ->options(Enquiry::CHANNELS),
                SelectFilter::make('responsible_id')
                    ->label('Responsible')
                    ->relationship('responsible', 'name'),        // pick a person
            ])
            ->recordActions([
                ViewAction::make(),                               // NEW: open the View page
                EditAction::make(),                               // only shown where the policy allows
            ])
            ->emptyStateHeading('No enquiries yet')               // shown when the list is empty
            ->emptyStateDescription('New enquiries will appear here.');
    }
}
<?php

namespace App\Filament\Resources\EnquirySources\Tables;

use App\Models\EnquirySource;                     // to read the "Ask for details" labels
use Filament\Actions\EditAction;                  // the "Edit" button on each row
use Filament\Tables\Columns\TextColumn;           // text column
use Filament\Tables\Columns\ToggleColumn;         // on/off switch inside the list
use Filament\Tables\Filters\TernaryFilter;        // all / yes / no filter
use Filament\Tables\Table;                        // table container

// The enquiry sources list: drag to reorder, switch on/off in place (both need sources.manage)
class EnquirySourcesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Columns: name, "ask for details" as a coloured badge, active switch
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('details_mode')->label('Ask for details')
                    ->formatStateUsing(fn (string $state) => EnquirySource::DETAILS_MODES[$state] ?? $state)   // show the label, not the stored word
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'required' => 'warning',          // amber
                        'optional' => 'info',             // blue
                        default => 'gray',                // grey
                    }),
                ToggleColumn::make('is_active')->label('Active')
                    ->disabled(fn () => ! auth()->user()->can('sources.manage')),   // locked for view-only users
            ])
            ->reorderable('sort_order')                   // drag rows to set the display order (hidden without sources.manage, via the policy)
            ->defaultSort('sort_order')                   // always show in display order
            // Filter: all / active only / inactive only
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),                       // hidden without sources.manage (via the policy)
            ])
            ->toolbarActions([]);                          // no bulk delete
    }
}
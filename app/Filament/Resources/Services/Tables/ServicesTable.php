<?php

namespace App\Filament\Resources\Services\Tables;

use Filament\Actions\EditAction;                  // the "Edit" button on each row
use Filament\Actions\ViewAction;                  // NEW: the "View" button on each row
use Filament\Tables\Columns\TextColumn;           // text column
use Filament\Tables\Columns\ToggleColumn;         // on/off switch inside the list
use Filament\Tables\Filters\TernaryFilter;        // all / yes / no filter
use Filament\Tables\Table;                        // table container

// The services list: drag to reorder, switch on/off in place (both need services.manage)
class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Columns: code (as a badge), name, active switch
            ->columns([
                TextColumn::make('code')->badge()->searchable(),
                TextColumn::make('name')->searchable(),
                ToggleColumn::make('is_active')->label('Active')
                    ->disabled(fn () => ! auth()->user()->can('services.manage')),   // locked for view-only users
            ])
            ->reorderable('sort_order')                   // drag rows to set the display order (hidden without services.manage)
            ->defaultSort('sort_order')                   // always show in display order
            // Filter: all / active only / inactive only
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                ViewAction::make(),                       // NEW: read-only page (anyone who can open Services)
                EditAction::make(),                       // hidden without services.manage
            ])
            ->toolbarActions([]);                          // no bulk delete
    }
}
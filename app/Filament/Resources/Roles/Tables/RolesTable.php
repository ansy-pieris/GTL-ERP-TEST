<?php

namespace App\Filament\Resources\Roles\Tables;

use Filament\Actions\EditAction;                         // the "Edit" button on each row
use Filament\Tables\Columns\TextColumn;                  // text column
use Filament\Tables\Table;                               // table container

// The roles list
class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Columns: name, how many people have it, how many permissions it includes
            ->columns([
                TextColumn::make('name')->label('Role')->searchable()->sortable(),
                TextColumn::make('users_count')->label('People')->counts('users')->badge()->sortable(),
                TextColumn::make('permissions_count')->label('Permissions')->counts('permissions')->sortable(),
            ])
            ->defaultSort('name')
            // Edit button on each row (hidden automatically when the policy says no)
            ->recordActions([
                EditAction::make(),
            ])
            // No bulk delete
            ->toolbarActions([]);
    }
}
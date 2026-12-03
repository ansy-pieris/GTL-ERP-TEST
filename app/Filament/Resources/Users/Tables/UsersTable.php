<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\Schemas\UserForm;         // to reuse the department list
use Filament\Actions\EditAction;                           // the "Edit" button on each row
use Filament\Tables\Columns\IconColumn;                    // tick/cross column
use Filament\Tables\Columns\TextColumn;                    // text column
use Filament\Tables\Filters\SelectFilter;                  // dropdown filter
use Filament\Tables\Filters\TernaryFilter;                 // yes / no / all filter
use Filament\Tables\Table;                                 // table container

// The users list
class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Columns shown in the list
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->label('Email address')->searchable(),
                TextColumn::make('designation')->searchable()->toggleable(),
                TextColumn::make('department')->badge()->sortable(),
                TextColumn::make('roles.name')->label('Roles')->badge()->color('primary'),   // each role as a green badge
                IconColumn::make('is_active')->label('Active')->boolean(),                   // tick = active, cross = inactive
                TextColumn::make('phone')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            // Filters above the list
            ->filters([
                SelectFilter::make('department')->options(UserForm::DEPARTMENTS),
                SelectFilter::make('roles')->relationship('roles', 'name')->multiple()->preload(),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            // Button on each row (hidden automatically when the policy says no)
            ->recordActions([
                EditAction::make(),
            ])
            // No bulk delete: staff are deactivated, not deleted
            ->toolbarActions([]);
    }
}
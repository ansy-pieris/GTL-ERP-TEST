<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;                                       // the User model
use Filament\Forms\Components\Select;                      // dropdown field
use Filament\Forms\Components\TextInput;                   // text box field
use Filament\Forms\Components\Toggle;                      // on/off switch
use Filament\Schemas\Components\Section;                   // a titled box that groups fields
use Filament\Schemas\Schema;                               // form container
use Illuminate\Database\Eloquent\Builder;                  // lets us filter the roles list

// The create/edit form for users
class UserForm
{
    // Department choices (also used by the table filter)
    public const DEPARTMENTS = [
        'Marketing' => 'Marketing',
        'Operations' => 'Operations',
        'Finance' => 'Finance',
        'HR' => 'HR',
        'Management' => 'Management',
        'IT' => 'IT',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Box 1: who the person is (CHANGED: no password field — new users get an invitation email instead)
                Section::make('Personal details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('email')->label('Email address')->email()->required()
                            ->unique(ignoreRecord: true),                       // no two users with the same email
                        TextInput::make('phone')->tel()->maxLength(30),
                    ]),

                // Box 2: their job
                Section::make('Work details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('designation')->maxLength(255)->placeholder('e.g. Marketing Executive'),
                        Select::make('department')->options(self::DEPARTMENTS),   // dropdown instead of free text
                    ]),

                // Box 3: what they can do in the system
                Section::make('Access')
                    ->columns(2)
                    ->schema([
                        // Roles: tick one or more. Admin / Super Admin only offered to Super Admins. Locked on your own account.
                        Select::make('roles')
                            ->relationship('roles', 'name', modifyQueryUsing: fn (Builder $query) =>
                                auth()->user()->can('users.manage_admins')
                                    ? $query
                                    : $query->whereNotIn('name', ['Super Admin', 'Admin']))
                            ->multiple()
                            ->preload()
                            ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                            ->helperText(fn (?User $record) => $record?->is(auth()->user()) ? 'You cannot change your own roles.' : null),

                        // Active: can this person log in? Locked on your own account so you can't lock yourself out.
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                            ->helperText(fn (?User $record) => $record?->is(auth()->user()) ? 'You cannot deactivate your own account.' : 'Inactive users cannot log in.'),
                    ]),
            ]);
    }
}
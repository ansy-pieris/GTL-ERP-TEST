<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\CheckboxList;              // a list of tick boxes
use Filament\Forms\Components\TextInput;                 // text box field
use Filament\Schemas\Components\Section;                 // a titled box that groups fields
use Filament\Schemas\Schema;                             // form container
use Illuminate\Database\Eloquent\Builder;                // lets us filter the permissions list
use Illuminate\Support\Str;                              // text helpers (for friendly labels)
use Spatie\Permission\Models\Permission;                 // Spatie's Permission model
use Spatie\Permission\Models\Role;                       // Spatie's Role model

// The create/edit form for roles
class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Box 1: the role name (locked for Super Admin — the "everything" rule depends on that exact name)
                Section::make('Role')
                    ->schema([
                        TextInput::make('name')->label('Role name')->required()->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g. Marketing - Standard')
                            ->disabled(fn (?Role $record) => $record?->name === 'Super Admin')
                            ->helperText(fn (?Role $record) => $record?->name === 'Super Admin' ? 'The Super Admin role cannot be renamed.' : null),
                    ]),

                // Box 2: what this role can do (hidden for Super Admin, who gets everything automatically)
                Section::make('Permissions')
                    ->description('Tick what people with this role are allowed to do.')
                    ->hidden(fn (?Role $record) => $record?->name === 'Super Admin')
                    ->schema([
                        CheckboxList::make('permissions')
                            ->hiddenLabel()
                            ->relationship('permissions', 'name', modifyQueryUsing: fn (Builder $query) =>
                                auth()->user()->can('users.manage_admins')
                                    ? $query->orderBy('name')
                                    : $query->where('name', '!=', 'users.manage_admins')->orderBy('name'))   // only Super Admins can hand out admin management
                            ->getOptionLabelFromRecordUsing(fn (Permission $record) => self::label($record->name))   // friendly labels
                            ->columns(3)
                            ->searchable()
                            ->bulkToggleable(),                                                              // "Select all / Deselect all"
                    ]),

                // Shown instead of the permissions box when editing Super Admin
                Section::make('Permissions')
                    ->description('Super Admin automatically has every permission, including new ones added in future.')
                    ->visible(fn (?Role $record) => $record?->name === 'Super Admin'),
            ]);
    }

    // Turns "rate_units.manage" into "Rate Units: manage" and "enquiries.view_own" into "Enquiries: view own"
    public static function label(string $permission): string
    {
        [$area, $action] = explode('.', $permission, 2);

        return Str::headline($area) . ': ' . str_replace('_', ' ', $action);
    }
}
<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;         // the "New user" page
use App\Filament\Resources\Users\Pages\EditUser;           // the "Edit user" page
use App\Filament\Resources\Users\Pages\ListUsers;          // the users list page
use App\Filament\Resources\Users\Schemas\UserForm;         // the form layout
use App\Filament\Resources\Users\Tables\UsersTable;        // the list layout
use App\Models\User;                                       // the User model this screen manages
use BackedEnum;                                            // type used for icons
use Filament\Resources\Resource;                           // base class for Filament screens
use Filament\Schemas\Schema;                               // form container
use Filament\Support\Icons\Heroicon;                       // Filament's icon set
use Filament\Tables\Table;                                 // table container
use UnitEnum;                                              // type used for menu group names

// Connects the User model to the panel: menu entry, form, table and pages
class UserResource extends Resource
{
    protected static ?string $model = User::class;                                        // which model this screen manages
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;    // CHANGED: "people" icon in the menu
    protected static string|UnitEnum|null $navigationGroup = 'Administration';           // NEW: shown under "Administration" in the sidebar
    protected static ?int $navigationSort = 1;                                            // NEW: first item in that group
    protected static ?string $recordTitleAttribute = 'name';                              // use the name in titles, e.g. "Edit Prasad Pieris"

    // The form (see UserForm.php)
    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    // The list (see UsersTable.php)
    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    // Related lists shown under a user (none yet)
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    // The three pages and their web addresses
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
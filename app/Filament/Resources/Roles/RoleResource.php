<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;       // the "New role" page
use App\Filament\Resources\Roles\Pages\EditRole;         // the "Edit role" page
use App\Filament\Resources\Roles\Pages\ListRoles;        // the roles list page
use App\Filament\Resources\Roles\Schemas\RoleForm;       // the form layout
use App\Filament\Resources\Roles\Tables\RolesTable;      // the list layout
use BackedEnum;                                          // type used for icons
use Filament\Resources\Resource;                         // base class for Filament screens
use Filament\Schemas\Schema;                             // form container
use Filament\Support\Icons\Heroicon;                     // Filament's icon set
use Filament\Tables\Table;                               // table container
use Spatie\Permission\Models\Role;                       // Spatie's Role model (lives in the package, not app/Models)
use UnitEnum;                                            // type used for menu group names

// Connects Spatie's Role model to the panel: menu entry, form, table and pages
class RoleResource extends Resource
{
    protected static ?string $model = Role::class;                                          // which model this screen manages
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck; // shield icon in the menu
    protected static string|UnitEnum|null $navigationGroup = 'Administration';             // under "Administration", with Users
    protected static ?int $navigationSort = 2;                                              // after Users
    protected static ?string $recordTitleAttribute = 'name';                                // use the name in titles, e.g. "Edit Admin"

    // The form (see RoleForm.php)
    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    // The list (see RolesTable.php)
    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    // Related lists shown under a role (none yet)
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
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
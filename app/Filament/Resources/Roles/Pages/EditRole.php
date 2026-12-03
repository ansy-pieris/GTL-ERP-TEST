<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;           // the Roles screen this page belongs to
use Filament\Actions\DeleteAction;                       // the Delete button (shown only if the policy allows)
use Filament\Resources\Pages\EditRecord;                 // base class for "edit" pages
use Spatie\Permission\PermissionRegistrar;               // Spatie's saved copy of permissions

// The "Edit role" page
class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    // Delete button at the top; after deleting, clear Spatie's saved copy
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->after(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions()),
        ];
    }

    // After saving: clear Spatie's saved copy so permission changes take effect immediately
    protected function afterSave(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
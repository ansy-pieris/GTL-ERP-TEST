<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;           // the Roles screen this page belongs to
use Filament\Resources\Pages\CreateRecord;               // base class for "create" pages
use Spatie\Permission\PermissionRegistrar;               // Spatie's saved copy of permissions

// The "New role" page
class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    // Before saving: roles are for staff ("web") logins — the form doesn't ask, so fill it in
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['guard_name'] = 'web';

        return $data;
    }

    // After saving: clear Spatie's saved copy so the new role works immediately
    protected function afterCreate(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
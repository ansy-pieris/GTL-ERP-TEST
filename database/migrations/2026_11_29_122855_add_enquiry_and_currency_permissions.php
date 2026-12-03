<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Spatie\Permission\Models\Permission;                          // the permissions table
use Spatie\Permission\Models\Role;                                // the roles table
use Spatie\Permission\PermissionRegistrar;                        // used to clear the permission cache

return new class extends Migration
{
    // Runs once on "php artisan migrate": creates the new permissions and adds them to EXISTING roles
    public function up(): void
    {
        foreach (['enquiries.assign', 'currencies.view', 'currencies.manage'] as $name) {
            Permission::findOrCreate($name, 'web');               // create only if it isn't there yet
        }

        $give = [                                                 // role name => permissions to add
            'Admin'                => ['currencies.manage'],
            'Finance - Standard'   => ['currencies.manage'],
            'Marketing - Approver' => ['enquiries.assign'],
        ];

        foreach ($give as $roleName => $permissions) {
            Role::where('name', $roleName)->where('guard_name', 'web')->first()  // find the role…
                ?->givePermissionTo($permissions);                               // …add (never removes); skip if missing
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions(); // take effect straight away
    }

    // Runs on rollback: removes the 3 permissions (and with them, from every role)
    public function down(): void
    {
        Permission::whereIn('name', ['enquiries.assign', 'currencies.view', 'currencies.manage'])
            ->where('guard_name', 'web')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Spatie\Permission\Models\Permission;                          // the permissions table
use Spatie\Permission\PermissionRegistrar;                        // used to clear the permission cache

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the "really delete Master Data" permission
    public function up(): void
    {
        Permission::findOrCreate('master_data.delete', 'web');   // create it only if it isn't there yet
        app(PermissionRegistrar::class)->forgetCachedPermissions(); // so the system sees it straight away
    }

    // Runs on rollback: removes the permission again
    public function down(): void
    {
        Permission::where('name', 'master_data.delete')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
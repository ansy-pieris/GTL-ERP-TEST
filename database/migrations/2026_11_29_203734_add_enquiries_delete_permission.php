<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Spatie\Permission\Models\Permission;                          // the permissions table
use Spatie\Permission\PermissionRegistrar;                        // used to clear the permission cache

return new class extends Migration
{
    // Runs on "php artisan migrate": creates "really delete enquiries" (no role gets it; Super Admin has it automatically)
    public function up(): void
    {
        Permission::findOrCreate('enquiries.delete', 'web');      // create only if it isn't there yet
        app(PermissionRegistrar::class)->forgetCachedPermissions(); // take effect straight away
    }

    // Runs on rollback: removes the permission
    public function down(): void
    {
        Permission::where('name', 'enquiries.delete')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
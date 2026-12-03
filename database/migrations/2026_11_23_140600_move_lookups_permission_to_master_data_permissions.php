<?php

use Illuminate\Database\Migrations\Migration;   // base class for every migration
use Spatie\Permission\Models\Permission;        // Spatie's Permission model
use Spatie\Permission\PermissionRegistrar;      // Spatie's saved copy of permissions

// One-time change: replace "lookups.manage" with view + manage permissions for services, activities and sources
return new class extends Migration
{
    // The six new permissions
    private array $newPermissions = [
        'services.view', 'services.manage',
        'activities.view', 'activities.manage',
        'sources.view', 'sources.manage',
    ];

    // Runs once on "php artisan migrate"
    public function up(): void
    {
        // 1. Create the six new permissions (if they don't exist yet)
        foreach ($this->newPermissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // 2. Every role that had lookups.manage gets the three "manage" permissions instead; then 3. delete lookups.manage
        $old = Permission::where('name', 'lookups.manage')->where('guard_name', 'web')->first();

        if ($old) {
            foreach ($old->roles as $role) {
                $role->givePermissionTo(['services.manage', 'activities.manage', 'sources.manage']);
            }

            $old->delete();                                       // also removes it from every role and person
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();   // make the change take effect immediately
    }

    // Runs on "php artisan migrate:rollback": brings lookups.manage back for roles that could manage services
    public function down(): void
    {
        $old = Permission::firstOrCreate(['name' => 'lookups.manage', 'guard_name' => 'web']);
        $services = Permission::where('name', 'services.manage')->first();

        foreach ($services?->roles ?? [] as $role) {
            $role->givePermissionTo($old);
        }

        Permission::whereIn('name', $this->newPermissions)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
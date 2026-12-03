<?php

namespace Database\Seeders;

use App\Models\User;                                  // the staff user model
use Illuminate\Database\Seeder;                       // base class for seeders
use Spatie\Permission\Models\Permission;              // Spatie's permission model
use Spatie\Permission\Models\Role;                    // Spatie's role model
use Spatie\Permission\PermissionRegistrar;            // Spatie's in-memory cache of permissions

// Creates the starting permissions and roles. Safe to run again: it never duplicates, and never undoes changes made from the Roles screen.
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Clear Spatie's saved copy so new permissions are seen straight away
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Every permission in the system so far (area.action). Developers add to this list as new features are built.
        $permissions = [
            'users.manage', 'users.manage_admins', 'roles.manage',             // users and roles
            'services.view', 'services.manage',                                // Master Data — services (incl. types, questions, packaging)
            'activities.view', 'activities.manage',                            // Master Data — service activities
            'sources.view', 'sources.manage',                                  // Master Data — enquiry sources
            'currencies.view', 'currencies.manage',                            // Master Data — currencies
            'master_data.delete',                                              // really delete Master Data mistakes (Super Admin)
            'customers.view', 'customers.create', 'customers.edit',            // customers
            'customers.delete',                                                // really delete customers (Super Admin)
            'enquiries.view_own', 'enquiries.view_all', 'enquiries.create', 'enquiries.edit',   // enquiries
            'enquiries.assign',                                                // assign enquiries to a marketing person
            'enquiries.delete',                                                // NEW: really delete enquiries (Super Admin)
            'evaluations.operations', 'evaluations.finance',                   // internal evaluation
            'quotations.create', 'quotations.approve', 'quotations.view_margins',               // quotations
            'rate_units.manage',                                               // rate units
            'rate_card.view', 'rate_card.manage',                              // rate card (standard prices)
            'customer_rates.manage', 'customer_rates.approve',                 // customer agreed rates
            'costs.view', 'costs.manage', 'costs.approve',                     // cost list (what GTL pays)
            'activity.view',                                                   // activity log
        ];

        // Create each permission only if it doesn't exist yet
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // 3. Starting roles and their starting permissions (Super Admin gets everything via AppServiceProvider, so none listed)
        $marketingStandard = [
            'customers.view', 'customers.create', 'customers.edit',
            'enquiries.view_own', 'enquiries.create', 'enquiries.edit',
            'quotations.create', 'rate_card.view',
        ];

        $roles = [
            'Super Admin'           => [],
            'Admin'                 => ['users.manage', 'roles.manage', 'services.manage', 'activities.manage', 'sources.manage',
                                        'currencies.manage', 'activity.view'],
            'Marketing - Standard'  => $marketingStandard,
            'Marketing - Approver'  => array_merge($marketingStandard, ['enquiries.view_all', 'enquiries.assign',
                                        'quotations.approve', 'customer_rates.manage']),
            'Rate Card - Manage'    => ['rate_card.view', 'rate_card.manage'],
            'Operations - Standard' => ['customers.view', 'enquiries.view_all', 'evaluations.operations'],
            'Finance - Standard'    => ['customers.view', 'enquiries.view_all', 'evaluations.finance', 'quotations.view_margins',
                                        'rate_units.manage', 'costs.view', 'costs.approve', 'customer_rates.approve',
                                        'currencies.manage'],
            'HR - Costs'            => ['costs.view', 'costs.manage'],
            'Management'            => ['customers.view', 'enquiries.view_all', 'rate_card.view', 'costs.view',
                                        'quotations.approve', 'quotations.view_margins', 'customer_rates.approve', 'activity.view'],
        ];

        // Create each role; give it its starting permissions ONLY when it's brand new (so later edits from the screen are kept)
        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($rolePermissions);
            }
        }

        // 4. Make the first IT account Super Admin (if that user exists)
        $superAdmin = User::where('email', 'anselm.pieris@gtllanka.com')->first();

        if ($superAdmin) {
            $superAdmin->assignRole('Super Admin');
        }

        // Clear the saved copy again so everything above takes effect immediately
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
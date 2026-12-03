<?php

namespace App\Policies;

use App\Models\User;                                     // the logged-in staff member
use Spatie\Permission\Models\Role;                       // the role being checked

// Protection rules for the Roles screen
class RolePolicy
{
    // Open the Roles screen
    public function viewAny(User $user): bool
    {
        return $user->can('roles.manage');
    }

    // Look at one role
    public function view(User $user, Role $role): bool
    {
        return $user->can('roles.manage');
    }

    // Create a new role
    public function create(User $user): bool
    {
        return $user->can('roles.manage');
    }

    // Edit a role: protected roles can only be edited by Super Admins
    public function update(User $user, Role $role): bool
    {
        if (! $user->can('roles.manage')) {
            return false;
        }

        return ! $this->isProtected($role) || $user->can('users.manage_admins');
    }

    // Delete a role: same as edit, never Super Admin, and only if nobody has the role
    public function delete(User $user, Role $role): bool
    {
        return $this->update($user, $role)
            && $role->name !== 'Super Admin'
            && $role->users()->count() === 0;
    }

    // Bulk delete, restore and permanent delete: not allowed
    public function deleteAny(User $user): bool { return false; }
    public function restore(User $user, Role $role): bool { return false; }
    public function forceDelete(User $user, Role $role): bool { return false; }

    // Protected = Super Admin, Admin, or any role that can manage admins
    private function isProtected(Role $role): bool
    {
        return in_array($role->name, ['Super Admin', 'Admin'])
            || $role->permissions->contains('name', 'users.manage_admins');
    }
}
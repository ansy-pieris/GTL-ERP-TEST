<?php

namespace App\Policies;

use App\Models\User;                                       // the User model

// Protection rules for the Users screen. Filament checks these before showing buttons or saving.
class UserPolicy
{
    // Open the Users screen
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    // Look at one user
    public function view(User $user, User $model): bool
    {
        return $user->can('users.manage');
    }

    // Create a new user
    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    // Edit a user: Admins and Super Admins can only be edited by Super Admins
    public function update(User $user, User $model): bool
    {
        if (! $user->can('users.manage')) {
            return false;
        }

        if ($model->hasAnyRole(['Super Admin', 'Admin'])) {
            return $user->can('users.manage_admins');
        }

        return true;
    }

    // Delete a user: Super Admins only, and never yourself (normal practice is to deactivate)
    public function delete(User $user, User $model): bool
    {
        return $user->can('users.manage_admins') && ! $user->is($model);
    }

    // Bulk delete, restore and permanent delete: not allowed for anyone
    public function deleteAny(User $user): bool { return false; }
    public function restore(User $user, User $model): bool { return false; }
    public function forceDelete(User $user, User $model): bool { return false; }
}
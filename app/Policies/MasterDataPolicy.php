<?php

namespace App\Policies;

use App\Models\User;                          // the logged-in staff member
use Illuminate\Database\Eloquent\Model;       // any Master Data record

// Shared rules for every Master Data list. Each list's policy extends this and sets its prefix (services, sources, activities).
abstract class MasterDataPolicy
{
    // The list's permission prefix — set by each child policy, e.g. "services"
    protected string $prefix;

    // Open the screen (also decides whether it shows in the sidebar): view OR manage
    public function viewAny(User $user): bool
    {
        return $user->can("{$this->prefix}.view") || $user->can("{$this->prefix}.manage");
    }

    // Look at one item: view OR manage
    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    // Add an item: manage only
    public function create(User $user): bool
    {
        return $user->can("{$this->prefix}.manage");
    }

    // Edit an item or switch it on/off: manage only
    public function update(User $user, Model $model): bool
    {
        return $user->can("{$this->prefix}.manage");
    }

    // Drag-and-drop ordering: manage only
    public function reorder(User $user): bool
    {
        return $user->can("{$this->prefix}.manage");
    }

    // Delete: never — items are switched off instead, so old records still show them
    public function delete(User $user, Model $model): bool { return false; }
    public function deleteAny(User $user): bool { return false; }
    public function restore(User $user, Model $model): bool { return false; }
    public function forceDelete(User $user, Model $model): bool { return false; }
}
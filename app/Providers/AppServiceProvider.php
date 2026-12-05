<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use Filament\Support\Facades\FilamentIcon;
use Filament\View\PanelsIconAlias;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Force HTTPS URLs in production (Render)
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // Super Admin permission handling
        Gate::before(fn ($user, $ability) => str_contains($ability, '.') && $user->hasRole('Super Admin') ? true : null);

        // Register Role policy
        Gate::policy(Role::class, RolePolicy::class);

        // Default password rules
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols()->uncompromised());

        // Sidebar hamburger icons
        FilamentIcon::register([
            PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => 'heroicon-o-bars-3',
            PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => 'heroicon-o-bars-3',
        ]);
    }
}

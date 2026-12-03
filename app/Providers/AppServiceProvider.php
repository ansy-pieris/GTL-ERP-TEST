<?php

namespace App\Providers;

use App\Policies\RolePolicy;                          // protection rules for roles
use Filament\Support\Facades\FilamentIcon;            // lets us replace Filament's built-in icons
use Filament\View\PanelsIconAlias;                    // the names of Filament's panel icons
use Illuminate\Support\Facades\Gate;                  // Laravel's permission checker
use Illuminate\Support\ServiceProvider;               // base class for service providers
use Illuminate\Validation\Rules\Password;             // Laravel's password rules
use Spatie\Permission\Models\Role;                    // Spatie's Role model
use Illuminate\Support\Facades\URL;

// App-wide setup that runs every time the app starts
class AppServiceProvider extends ServiceProvider
{
    // Register services (nothing needed yet)
    public function register(): void
    {
        //
    }

    // Runs after everything is loaded
    public function boot(): void
    {
                // Force HTTPS when running behind Render's reverse proxy
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
        // Super Admin passes every PERMISSION check (names with a dot); policy safety rules still apply to them
        Gate::before(fn ($user, $ability) => str_contains($ability, '.') && $user->hasRole('Super Admin') ? true : null);

        // Policies Laravel can't find by name (Spatie's Role model isn't in app/Models). Our own models' policies are found automatically.
        Gate::policy(Role::class, RolePolicy::class);

        // Password rules — 8+ chars, upper & lower case, number, symbol, not a known leaked password
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols()->uncompromised());

        // Use the hamburger icon (☰) instead of arrows for collapsing and expanding the sidebar
        FilamentIcon::register([
            PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => 'heroicon-o-bars-3',
            PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => 'heroicon-o-bars-3',
        ]);
    }
}
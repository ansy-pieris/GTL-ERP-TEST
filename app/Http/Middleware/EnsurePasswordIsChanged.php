<?php

namespace App\Http\Middleware;

use App\Filament\Pages\ChangePassword;                 // the page we send people to
use Closure;                                           // "carry on to the page" step
use Illuminate\Http\Request;                           // the incoming page request
use Symfony\Component\HttpFoundation\Response;         // the page sent back

// Runs before every panel page: people on a temporary password are sent to "Change your password"
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // On a temporary password, and not already on the change page or signing out? → send them to the change page
        if ($user?->must_change_password
            && ! $request->routeIs('filament.admin.pages.change-password', 'filament.admin.auth.logout')) {
            return redirect()->to(ChangePassword::getUrl());
        }

        // Otherwise, carry on to the page they asked for
        return $next($request);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\User;                                     // the staff user model
use Filament\Facades\Filament;                           // to get the login page address
use Filament\Notifications\Notification;                 // pop-up message shown on the login page
use Illuminate\Http\Request;                             // the submitted form
use Illuminate\Support\Facades\Password;                 // Laravel's password-link system
use Illuminate\Validation\Rules\Password as PasswordRule; // the password strength rules (set in AppServiceProvider)

// Handles the "Accept invitation" page that new staff open from their welcome email
class InvitationController extends Controller
{
    // Show the page: the secure token comes from the link address, the email from "?email=..." in the link
    public function show(Request $request, string $token)
    {
        return view('filament.invitation', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    // Save the password: check the form, check the link (real, matches the email, under 60 min old), then save
    public function store(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],   // "confirmed" = both boxes must match
        ]);

        // The "invitations" broker checks the link using the 60-minute limit, then runs the code below
        $status = Password::broker('invitations')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();   // normal save → the automatic rule records password_set_at
            }
        );

        // Success: go to the login page with a green message
        if ($status === Password::PASSWORD_RESET) {
            Notification::make()->title('Your password has been set. You can now sign in.')->success()->send();

            return redirect()->to(Filament::getLoginUrl());
        }

        // Failed (expired or wrong link): back to the page with the error message
        return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
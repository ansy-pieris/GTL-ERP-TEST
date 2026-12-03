<?php

namespace App\Filament\Pages;

use Filament\Facades\Filament;                         // panel helpers (dashboard address, login guard name)
use Filament\Forms\Components\TextInput;               // text box field
use Filament\Notifications\Notification;               // green pop-up message
use Filament\Pages\Page;                               // base class for custom panel pages
use Filament\Schemas\Schema;                           // form container
use Illuminate\Validation\Rules\Password;              // the password strength rules (set in AppServiceProvider)

// "Change your password" page: where people on a temporary password are sent (hidden from the menu)
class ChangePassword extends Page
{
    protected string $view = 'filament.Pages.change-password';      // the Blade file that draws this page
    protected static bool $shouldRegisterNavigation = false;         // don't show it in the sidebar
    protected static ?string $slug = 'change-password';              // web address: /admin/change-password
    protected static ?string $title = 'Change your password';        // page heading

    public ?array $data = [];                                        // holds what's typed into the form

    // When the page opens: start with an empty form
    public function mount(): void
    {
        $this->form->fill();
    }

    // The form: new password (must meet the strength rules and match the confirmation) + confirmation
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('password')->label('New password')->password()->revealable()->required()
                    ->rule(Password::default())
                    ->same('passwordConfirmation'),
                TextInput::make('passwordConfirmation')->label('Confirm new password')->password()->revealable()->required()
                    ->dehydrated(false),                                                     // only used for checking, not saved
            ])
            ->statePath('data');
    }

    // Save: store the new password (the automatic rule in User.php then switches must_change_password off)
    public function save(): void
    {
        $data = $this->form->getState();
        $user = auth()->user();

        $user->forceFill(['password' => $data['password']])->save();

        // Keep them logged in: update the remembered password in their session (same as Filament's profile page)
        request()->session()->put(['password_hash_' . Filament::getAuthGuard() => $user->getAuthPassword()]);

        Notification::make()->title('Your password has been changed.')->success()->send();

        $this->redirect(Filament::getUrl());                                                 // go to the dashboard
    }
}
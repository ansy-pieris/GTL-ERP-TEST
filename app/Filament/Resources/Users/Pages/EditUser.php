<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;   // the Users screen this page belongs to
use Filament\Actions\Action;                     // a custom button / pop-up
use Filament\Actions\DeleteAction;               // the Delete button (shown only if the policy allows)
use Filament\Forms\Components\TextInput;         // the box that shows the temporary password
use Filament\Notifications\Notification;         // pop-up messages
use Filament\Resources\Pages\EditRecord;         // base class for "edit" pages
use Filament\Support\Icons\Heroicon;             // icons for the buttons

// The "Edit user" page
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    // Buttons at the top of the page
    protected function getHeaderActions(): array
    {
        return [
            // Emails the right link (welcome or reset) and logs the person out on every device
            Action::make('sendPasswordLink')
                ->label('Send password link')
                ->icon(Heroicon::OutlinedEnvelope)
                ->requiresConfirmation()
                ->modalDescription(fn () => ($this->record->password_set_at === null
                    ? 'A welcome email with a link to set their password will be sent to ' . $this->record->email . '.'
                    : 'A password reset link will be emailed to ' . $this->record->email . '.')
                    . ' They will be logged out on all devices.')
                ->action(function () {
                    $this->record->logOutEverywhere();
                    $this->record->sendPasswordLink();

                    Notification::make()->title('Password link sent to ' . $this->record->email)->success()->send();
                }),

            // Sets a temporary password, logs them out everywhere, then shows the copyable password box (hidden on your own account)
            Action::make('setTemporaryPassword')
                ->label('Set temporary password')
                ->icon(Heroicon::OutlinedKey)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('A temporary password will be created and shown to you once. The user will be logged out on all devices and must choose a new password at their next login.')
                ->visible(fn () => ! $this->record->is(auth()->user()))
                ->action(function () {
                    $temporary = $this->record->setTemporaryPassword();
                    $this->record->logOutEverywhere();

                    $this->replaceMountedAction('showTemporaryPassword', ['password' => $temporary]);   // CHANGED: swap this pop-up for the password box
                }),

            DeleteAction::make(),
        ];
    }

    // The pop-up box showing the temporary password alone, in a fixed-width font, with a copy button
    public function showTemporaryPasswordAction(): Action
    {
        return Action::make('showTemporaryPassword')
            ->modalHeading('Temporary password')
            ->modalDescription(fn () => 'Give this to ' . $this->record->name . '. It will not be shown again.')
            ->fillForm(fn (array $arguments) => ['password' => $arguments['password']])            // put the password into the box
            ->schema([
                TextInput::make('password')
                    ->hiddenLabel()
                    ->readOnly()                                                                    // can't be edited
                    ->copyable(copyMessage: 'Copied')                                               // copy button next to the box
                    ->extraInputAttributes(['class' => 'font-mono text-lg tracking-wider']),        // typewriter font, larger, spaced out
            ])
            ->closeModalByClickingAway(false)      // NEW: clicking outside doesn't close it
            ->closeModalByEscaping(false)          // NEW: pressing Esc doesn't close it
            ->modalSubmitAction(false)                                                              // no "Submit" button
            ->modalCancelActionLabel('Done');                                                       // just a "Done" button
    }
}
<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;   // the Users screen this page belongs to
use Filament\Resources\Pages\CreateRecord;       // base class for "create" pages
use Illuminate\Support\Str;                      // to make a random password

// The "New user" page
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    // Before saving: fill the required password column with a long random password nobody knows
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = Str::random(64);

        return $data;
    }

    // CHANGED: after saving, send the right link — a new user has never set a password, so they get the welcome email
    protected function afterCreate(): void
    {
        $this->record->sendPasswordLink();
    }

    // The message shown after saving
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'User created. Invitation sent to ' . $this->record->email;
    }
}
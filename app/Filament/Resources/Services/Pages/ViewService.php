<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;   // the Services screen this page belongs to
use Filament\Actions\EditAction;                        // "Edit" button (shown only with services.manage)
use Filament\Resources\Pages\ViewRecord;                // base class for read-only "view" pages

// Read-only service page: for people who can view services or manage activities, but not edit the service
class ViewService extends ViewRecord
{
    protected static string $resource = ServiceResource::class;

    // Button at the top: Edit (hidden automatically without services.manage, via the policy)
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
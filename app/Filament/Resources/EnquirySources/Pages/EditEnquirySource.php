<?php

namespace App\Filament\Resources\EnquirySources\Pages;

use App\Filament\Resources\EnquirySources\EnquirySourceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEnquirySource extends EditRecord
{
    protected static string $resource = EnquirySourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

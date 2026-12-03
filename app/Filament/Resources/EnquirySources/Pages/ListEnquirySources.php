<?php

namespace App\Filament\Resources\EnquirySources\Pages;

use App\Filament\Resources\EnquirySources\EnquirySourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEnquirySources extends ListRecords
{
    protected static string $resource = EnquirySourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

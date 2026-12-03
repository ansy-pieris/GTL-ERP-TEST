<?php

namespace App\Filament\Resources\EnquirySources\Schemas;

use App\Models\EnquirySource;                 // to read the "Ask for details" choices
use Filament\Forms\Components\Select;         // dropdown field
use Filament\Forms\Components\TextInput;      // text box field
use Filament\Forms\Components\Toggle;         // on/off switch
use Filament\Schemas\Components\Section;      // a titled box that groups fields
use Filament\Schemas\Schema;                  // form container

// The create/edit form for enquiry sources
class EnquirySourceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enquiry source')
                    ->columns(2)
                    ->schema([
                        // Name: required and unique
                        TextInput::make('name')->required()->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g. Trade fair'),

                        // Ask for details: does the enquiry form show a "Please specify" box when this source is picked?
                        Select::make('details_mode')->label('Ask for details')
                            ->options(EnquirySource::DETAILS_MODES)
                            ->default('none')
                            ->required()
                            ->native(false)
                            ->helperText('Whether the enquiry form asks "Please specify" when this source is picked.'),

                        // Active: on by default; switched off = hidden from dropdowns, old enquiries still show it
                        Toggle::make('is_active')->label('Active')->default(true)
                            ->helperText('Inactive sources are hidden from dropdowns, but old enquiries still show them.'),
                    ]),
            ]);
    }
}
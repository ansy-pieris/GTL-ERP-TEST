<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Models\Service;                       // for the PERIOD_UNITS list
use Filament\Forms\Components\CheckboxList;   // tick boxes (period units)
use Filament\Forms\Components\TextInput;      // text box field
use Filament\Forms\Components\Toggle;         // on/off switch
use Filament\Schemas\Components\Section;      // a titled box that groups fields
use Filament\Schemas\Components\Utilities\Get; // reads another field's current value
use Filament\Schemas\Schema;                  // form container

// The create/edit form for services
class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Service')
                    ->columns(2)
                    ->columnSpanFull()                    // full width, so the two boxes sit one under the other
                    ->schema([
                        // Short code: required, unique, saved in capitals (typing "wh" saves "WH")
                        TextInput::make('code')->required()->maxLength(10)
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g. WH')
                            ->dehydrateStateUsing(fn (string $state) => strtoupper(trim($state))),

                        // Full name: required and unique
                        TextInput::make('name')->required()->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g. Warehouse'),

                        // Active: on by default; switched off = hidden from dropdowns, old records still show it
                        Toggle::make('is_active')->label('Active')->default(true)
                            ->helperText('Inactive services are hidden from dropdowns, but old records still show them.'),
                    ]),

                // The fixed parts of this service's block on the customer's enquiry form
                Section::make('Enquiry form settings')
                    ->description('"Required from" (start date) is always asked for every service.')
                    ->columns(2)
                    ->columnSpanFull()                    // full width
                    ->schema([
                        // Cargo rows: packaging + L / W / H / weight / volume / quantity, each with N/A
                        Toggle::make('asks_cargo_details')->label('Ask for cargo details')
                            ->helperText('Turn on if customers need to tell us about their cargo (packaging and sizes).'),   // CHANGED: when to turn on

                        // "How long" field; live() so the period settings below show / hide straight away
                        Toggle::make('asks_period')->label('Ask for period')->default(true)->live()
                            ->helperText('Shows the "how long" question to the customer.'),

                        // The wording the customer sees, e.g. "Contract period" — required while the period is asked
                        TextInput::make('period_label')->label('Period label')->maxLength(100)
                            ->placeholder('e.g. Contract period')
                            ->helperText('The heading the customer sees, e.g. "Contract period". ')   // CHANGED
                            ->required(fn (Get $get) => (bool) $get('asks_period'))
                            ->visible(fn (Get $get) => (bool) $get('asks_period')),

                        // Which units the customer can pick — at least one, unless Ongoing or One-off is allowed
                        CheckboxList::make('period_units')->label('Units allowed')
                            ->options(Service::PERIOD_UNITS)      // Days / Weeks / Months / Years
                            ->columns(4)                          // all 4 in one row
                            ->helperText('What the customer can pick next to the number".')   // CHANGED
                            ->required(fn (Get $get) => $get('asks_period') && ! $get('allows_ongoing') && ! $get('allows_one_off'))
                            ->visible(fn (Get $get) => (bool) $get('asks_period')),

                        // Extra choice "Ongoing" (no end date); live() so the units rule above updates straight away
                        Toggle::make('allows_ongoing')->label('Allow "Ongoing"')->live()
                            ->helperText('Turn on if this service can run with no end date, until the customer says stop.')   // CHANGED: when to turn on
                            ->visible(fn (Get $get) => (bool) $get('asks_period')),

                        // Extra choice "One-off" (a single job); live() for the same reason
                        Toggle::make('allows_one_off')->label('Allow "One-off"')->live()
                            ->helperText('Turn on if this service can be a single job with no period.')   // CHANGED: when to turn on
                            ->visible(fn (Get $get) => (bool) $get('asks_period')),
                    ]),
            ]);
    }
}
<?php

namespace App\Filament\Resources\Services\RelationManagers;       // same folder as the activities tab

use Filament\Actions\CreateAction;                                // "Add type" button
use Filament\Actions\DeleteAction;                                // NEW: "Delete" button (Super Admin, via the policy)
use Filament\Actions\EditAction;                                  // "Edit" button on each row
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Resources\RelationManagers\RelationManager;          // base class for tabs under a record
use Filament\Schemas\Schema;                                      // holds the form fields
use Filament\Tables\Columns\TextColumn;                           // plain text column
use Filament\Tables\Columns\ToggleColumn;                         // on/off switch inside the table
use Filament\Tables\Table;                                        // the table itself
use Illuminate\Validation\Rules\Unique;                           // used to fine-tune the "no duplicates" rule

// The Types tab on a service (e.g. Warehouse rent → Ambient, Cool room, Office, Yard)
class ServiceTypesRelationManager extends RelationManager
{
    protected static string $relationship = 'serviceTypes';       // uses Service::serviceTypes()

    protected static ?string $title = 'Service Types';                    // tab name shown on the page

    // Allow editing on the View page too
    public function isReadOnly(): bool
    {
        return false;
    }

    // The add / edit pop-up
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Type name')                              // e.g. "Cool room"
                ->required()                                      // can't be empty
                ->maxLength(100)                                  // keeps names short
                ->unique(                                         // no duplicates…
                    ignoreRecord: true,                           // …but editing itself is fine
                    modifyRuleUsing: fn (Unique $rule) => $rule
                        ->where('service_id', $this->getOwnerRecord()->id), // …only checked inside THIS service
                )
                ->validationMessages(['unique' => 'This type already exists for this service.']),
            Toggle::make('is_active')
                ->label('Active')                                 // off = hidden from customers
                ->default(true),                                  // new types start switched on
        ]);
    }

    // The list inside the tab
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')                        // name used in pop-up titles
            ->defaultSort('sort_order')                           // show in the order staff set
            ->reorderable('sort_order')                           // drag-and-drop reordering
            ->columns([
                TextColumn::make('name')
                    ->label('Type')
                    ->searchable(),                               // search box above the table
                ToggleColumn::make('is_active')
                    ->label('Active')                             // switch on/off right in the list
                    ->disabled(fn () => ! auth()->user()->can('services.manage')), // view-only users can't flip it
            ])
            ->headerActions([
                CreateAction::make()->label('Add type'),          // button above the table
            ])
            ->recordActions([
                EditAction::make(),                               // edit button on each row
                DeleteAction::make()                              // NEW: only shown if the policy allows (Super Admin, never used)
                    ->modalDescription('Use this only for test data or mistakes. To retire a type, switch it off instead.'),
            ])
            ->emptyStateHeading('No types yet')                   // shown when the list is empty
            ->emptyStateDescription("This service has no types, so customers won't see a Type dropdown.");
    }
}
<?php

namespace App\Filament\Resources\Services\RelationManagers;      // same folder as the Types and Activities tabs

use Filament\Actions\CreateAction;                                // "Add packaging" button
use Filament\Actions\DeleteAction;                                // "Delete" button (Super Admin only, via the policy)
use Filament\Actions\EditAction;                                  // "Edit" button on each row
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Resources\RelationManagers\RelationManager;          // base class for tabs under a record
use Filament\Schemas\Schema;                                      // holds the pop-up fields
use Filament\Tables\Columns\IconColumn;                           // tick / cross column
use Filament\Tables\Columns\TextColumn;                           // text column
use Filament\Tables\Columns\ToggleColumn;                         // on/off switch inside the table
use Filament\Tables\Table;                                        // the table itself
use Illuminate\Database\Eloquent\Model;                           // type hint for canViewForRecord
use Illuminate\Validation\Rules\Unique;                           // used to fine-tune the "no duplicates" rule

// The Packaging tab on a service — only shown when "Ask for cargo details" is on
class ServicePackagingRelationManager extends RelationManager
{
    protected static string $relationship = 'packagingTypes';     // uses Service::packagingTypes()

    protected static ?string $title = 'Packaging Types';                // tab name shown on the page

    // Only show this tab when the service asks for cargo details (and the user may see it)
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->asks_cargo_details && parent::canViewForRecord($ownerRecord, $pageClass);
    }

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
                ->label('Packaging')                              // e.g. "CTN", "Pallet", "Others"
                ->required()                                      // can't be empty
                ->maxLength(100)
                ->unique(                                         // no duplicates…
                    ignoreRecord: true,                           // …editing itself is fine
                    modifyRuleUsing: fn (Unique $rule) => $rule
                        ->where('service_id', $this->getOwnerRecord()->id), // …checked only inside THIS service
                )
                ->validationMessages(['unique' => 'This packaging already exists for this service.']),
            Toggle::make('asks_specify')
                ->label('Ask customer to specify')                // e.g. for "Others"
                ->helperText('When the customer picks this, a "Please specify" box appears.'),
            Toggle::make('is_active')
                ->label('Active')                                 // off = hidden from new enquiries
                ->default(true),                                  // new items start switched on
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
                    ->label('Packaging')
                    ->searchable(),                               // search box above the table
                IconColumn::make('asks_specify')
                    ->label('Specify box')
                    ->boolean(),                                  // tick or cross
                ToggleColumn::make('is_active')
                    ->label('Active')                             // switch on/off right in the list
                    ->disabled(fn () => ! auth()->user()->can('services.manage')),  // view-only users can't flip it
            ])
            ->headerActions([
                CreateAction::make()->label('Add packaging'),     // button above the table
            ])
            ->recordActions([
                EditAction::make(),                               // edit button on each row
                DeleteAction::make()                              // only visible to users the policy allows (Super Admin)
                    ->modalDescription('Use this only for mistakes. To retire packaging, switch it off instead.'),
            ])
            ->emptyStateHeading('No packaging yet')               // shown when the list is empty
            ->emptyStateDescription('Add the packaging customers can choose in their cargo details.');
    }
}
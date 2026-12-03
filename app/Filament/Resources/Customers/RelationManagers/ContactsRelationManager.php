<?php

namespace App\Filament\Resources\Customers\RelationManagers;      // tabs under a customer live here

use App\Models\Contact;                                           // TYPES list
use Filament\Actions\CreateAction;                                // "Add contact" button
use Filament\Actions\DeleteAction;                                // NEW: "Delete" button (Super Admin only, via the policy)
use Filament\Actions\EditAction;                                  // "Edit" button on each row
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Resources\RelationManagers\RelationManager;          // base class for tabs under a record
use Filament\Schemas\Schema;                                      // holds the pop-up fields
use Filament\Tables\Columns\IconColumn;                           // icon column (primary star)
use Filament\Tables\Columns\TextColumn;                           // text column
use Filament\Tables\Columns\ToggleColumn;                         // on/off switch inside the table
use Filament\Tables\Filters\TernaryFilter;                        // 3-choice filter (active / left / all)
use Filament\Tables\Table;                                        // the table itself

// The Contacts tab on a customer — the people at that company
class ContactsRelationManager extends RelationManager
{
    protected static string $relationship = 'contacts';           // uses Customer::contacts()

    protected static ?string $title = 'Contacts';                 // tab name shown on the page

    // Allow adding / editing on the View page
    public function isReadOnly(): bool
    {
        return false;
    }

    // The add / edit pop-up
    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)                                          // 2 fields per row
            ->components([
                TextInput::make('name')
                    ->label('Name')                               // e.g. Nimal Perera
                    ->required()
                    ->maxLength(150),
                TextInput::make('designation')
                    ->label('Designation')                        // job title
                    ->maxLength(100),
                TextInput::make('phone')
                    ->label('Phone')
                    ->tel()                                       // phone keypad on mobiles
                    ->maxLength(30)
                    ->requiredWithout('email')                    // required if there's no email
                    ->validationMessages(['required_without' => 'Enter a phone number or an email.']),
                TextInput::make('email')
                    ->label('Email')
                    ->email()                                     // must look like a real email address
                    ->maxLength(150)
                    ->requiredWithout('phone')                    // required if there's no phone
                    ->validationMessages(['required_without' => 'Enter a phone number or an email.']),
                Select::make('contact_type')
                    ->label('Type')
                    ->options(Contact::TYPES)                     // Main / Billing / Operations / Other
                    ->default('main')                             // starts as Main
                    ->required(),
                Toggle::make('is_primary')
                    ->label('Primary contact')                    // the main person to contact
                    ->helperText('Turning this on replaces the current primary contact.')
                    ->inline(false),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)                               // new contacts start switched on
                    ->helperText('Switch off when the person leaves the company.')
                    ->inline(false),
            ]);
    }

    // The list inside the tab
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')                        // name used in pop-up titles
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->description(fn (Contact $record) => $record->designation)   // job title in small text underneath
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->placeholder('—')
                    ->copyable(),                                 // copy button
                TextColumn::make('email')
                    ->label('Email')
                    ->placeholder('—')
                    ->copyable(),                                 // copy button
                TextColumn::make('contact_type')
                    ->label('Type')
                    ->badge()                                     // coloured pill
                    ->formatStateUsing(fn (string $state) => Contact::TYPES[$state] ?? $state),  // friendly name
                IconColumn::make('is_primary')
                    ->label('Primary')
                    ->icon(fn (bool $state) => $state ? 'heroicon-s-star' : null)   // star only for the primary
                    ->color('warning'),                           // gold star
                ToggleColumn::make('is_active')
                    ->label('Active')                             // switch on/off right in the list
                    ->disabled(fn () => ! auth()->user()->can('customers.edit')),   // view-only users can't flip it
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active only')                    // default view
                    ->falseLabel('Left the company')              // switched-off contacts
                    ->placeholder('All contacts')
                    ->default(true),                              // start on "Active only"
            ])
            ->headerActions([
                CreateAction::make()->label('Add contact'),       // only shown to users with customers.edit
            ])
            ->recordActions([
                EditAction::make(),                               // edit pop-up
                DeleteAction::make()                              // NEW: only shown if the policy allows (Super Admin)
                    ->modalDescription('Use this only for test data or mistakes. When someone leaves the company, switch them off instead.'),
            ])
            ->emptyStateHeading('No contacts yet')                // shown when the list is empty
            ->emptyStateDescription('Add the people you deal with at this company.');
    }
}
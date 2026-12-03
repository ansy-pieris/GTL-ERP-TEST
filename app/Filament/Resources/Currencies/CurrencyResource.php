<?php

namespace App\Filament\Resources\Currencies;                      // where this class lives

use App\Filament\Resources\Currencies\Pages\ManageCurrencies;     // the one-page list
use App\Models\Currency;                                          // the model this screen manages
use BackedEnum;                                                   // type used by the icon property
use Filament\Actions\EditAction;                                  // "Edit" button on each row
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Resources\Resource;                                  // base resource class
use Filament\Schemas\Schema;                                      // holds the pop-up fields
use Filament\Support\Icons\Heroicon;                              // icon list
use Filament\Tables\Columns\TextColumn;                           // text column
use Filament\Tables\Columns\ToggleColumn;                         // on/off switch inside the table
use Filament\Tables\Table;                                        // the table itself
use UnitEnum;                                                     // type used by the group property

// Master Data → Currencies (one page; Add / Edit open small pop-ups)
class CurrencyResource extends Resource
{
    protected static ?string $model = Currency::class;            // manages the currencies table

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;  // sidebar icon

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';  // sidebar group

    protected static ?int $navigationSort = 3;                    // position in the group

    protected static ?string $recordTitleAttribute = 'code';      // code used in pop-up titles

    // The add / edit pop-up
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Code')                                   // e.g. USD
                ->required()                                      // can't be empty
                ->length(3)                                       // exactly 3 letters
                ->unique(ignoreRecord: true)                      // no duplicates (editing itself is fine)
                ->placeholder('USD')                              // grey example
                ->dehydrateStateUsing(fn (string $state) => strtoupper(trim($state))),  // typing "usd" saves "USD"
            TextInput::make('name')
                ->label('Name')                                   // e.g. US Dollar
                ->required()
                ->maxLength(50)
                ->placeholder('US Dollar'),
            TextInput::make('symbol')
                ->label('Symbol')                                 // e.g. $ — CHANGED: optional
                ->maxLength(10)
                ->placeholder('$')
                ->helperText('Optional. If empty, quotations show the code instead (e.g. AED 5,000).'),
            Toggle::make('is_active')
                ->label('Active')                                 // off = hidden from dropdowns
                ->default(true),                                  // new currencies start switched on
        ]);
    }

    // The list
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')                           // show in the order staff set
            ->reorderable('sort_order')                           // drag-and-drop reordering
            ->columns([
                TextColumn::make('code')->label('Code')->searchable(),          // USD
                TextColumn::make('name')->label('Name')->searchable(),          // US Dollar
                TextColumn::make('symbol')->label('Symbol')->placeholder('—'),  // CHANGED: "—" if empty
                ToggleColumn::make('is_active')
                    ->label('Active')                             // switch on/off right in the list
                    ->disabled(fn () => ! auth()->user()->can('currencies.manage')),  // view-only users can't flip it
            ])
            ->recordActions([
                EditAction::make(),                               // edit pop-up (no delete)
            ]);
    }

    // One page only: the list with pop-ups
    public static function getPages(): array
    {
        return [
            'index' => ManageCurrencies::route('/'),              // /admin/currencies
        ];
    }
}
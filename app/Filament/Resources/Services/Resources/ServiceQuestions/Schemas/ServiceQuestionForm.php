<?php

namespace App\Filament\Resources\Services\Resources\ServiceQuestions\Schemas;

use App\Models\Service;                                           // type hint for the helper
use App\Models\ServiceQuestion;                                   // for the KINDS list
use Filament\Actions\Action;                                      // used to control the row remove (✕) button
use Filament\Forms\Components\Repeater;                           // "add another row" list (options)
use Filament\Forms\Components\Repeater\TableColumn;               // column headers for the options table
use Filament\Forms\Components\Select;                             // dropdown (kind, and "Shows for")
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Schemas\Components\Grid;                             // NEW: puts the 3 cards side by side
use Filament\Schemas\Components\Section;                          // a titled block (card)
use Filament\Schemas\Components\Utilities\Get;                    // reads another field's current value
use Filament\Schemas\Schema;                                      // holds the form
use Illuminate\Database\Eloquent\Builder;                         // used to filter the types list
use Illuminate\Database\Eloquent\Model;                           // NEW: the question / option being edited
use Illuminate\Validation\Rules\Unique;                           // used to fine-tune the "no duplicates" rule

// The Add / Edit question page — question and options save together with ONE Save
class ServiceQuestionForm
{
    // Helper: the service we're inside (Filament gives us the page as $livewire)
    protected static function service($livewire): ?Service
    {
        return $livewire->getParentRecord();
    }

    // CHANGED: the types offered in "Shows for" — this service's ACTIVE types,
    // plus any switched-off type already picked on this record (so saving never drops it silently)
    protected static function stickerQuery(Builder $query, $livewire, ?Model $record): Builder
    {
        $picked = $record?->serviceTypes()->pluck('service_types.id')->all() ?? [];   // already picked on this question / option
        return $query
            ->where('service_types.service_id', static::service($livewire)?->id)           // only THIS service's types
            ->where(fn (Builder $q) => $q
                ->where('service_types.is_active', true)                                   // active ones…
                ->orWhereIn('service_types.id', $picked))                                  // …or already picked
            ->orderBy('service_types.sort_order');                                         // in the order staff set
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)                                           // one block under another, full width
            ->components([

                // BLOCK 1 — the question itself
                Section::make('Question')
                    ->columns(2)                                   // 2 fields per row inside the block
                    ->schema([
                        TextInput::make('label')
                            ->label('Question')                    // e.g. "Floor load"
                            ->required()                           // can't be empty
                            ->maxLength(150)                       // keeps it short
                            ->unique(                              // no duplicates…
                                ignoreRecord: true,                // …editing itself is fine
                                modifyRuleUsing: fn (Unique $rule, $livewire) => $rule
                                    ->where('service_id', static::service($livewire)?->id), // …checked only inside THIS service
                            )
                            ->validationMessages(['unique' => 'This question already exists for this service.']),
                        Select::make('kind')
                            ->label('Kind')                        // how it looks to the customer
                            ->options(ServiceQuestion::KINDS)      // Dropdown / Checklist / Number / Text
                            ->required()                           // must pick one
                            ->live()                               // redraw the page when it changes
                            ->disabledOn('edit')                   // locked after saving
                            ->helperText(fn (string $operation) => $operation === 'edit'
                                ? "Kind can't be changed. Switch this question off and create a new one instead." //Edit helper text
                                : 'Options appear below when you pick Dropdown or Checklist.'), //create helper text
                        TextInput::make('section')
                            ->label('Section')                     // heading it's grouped under
                            ->maxLength(100)
                            ->datalist(fn ($livewire) => static::service($livewire)?->serviceQuestions()
                                ->reorder()                        // drop the default sort so "distinct" works
                                ->whereNotNull('section')          // only questions that have a section
                                ->distinct()                       // each heading once
                                ->orderBy('section')               // A to Z
                                ->pluck('section')                 // just the names
                                ->all() ?? [])                     // suggestions while typing
                            ->helperText('E.g. Warehouse specification. Leave empty for no heading.'),
                        TextInput::make('help_text')
                            ->label('Help text')                   // small grey hint under the box
                            ->maxLength(255)
                            ->helperText('Optional hint shown to the customer under the box.'),
                    ]),

                // CHANGED: BLOCKS 2–4 as 3 cards — side by side on laptops, one under another on phones
                Grid::make(['default' => 1, 'lg' => 3])->schema([

                    // BLOCK 2 — general settings
                    Section::make('Settings')
                        ->schema([
                            Toggle::make('is_required')
                                ->label('Required')                // customer must answer
                                ->helperText('Customer must answer this.'),
                            Toggle::make('is_active')
                                ->label('Active')                  // off = hidden from new enquiries
                                ->default(true)                    // new questions start switched on
                                ->helperText('Off = hidden from new enquiries.'),
                        ]),

                    // BLOCK 3 — question stickers: CHANGED to a compact multi-pick box (hidden if the service has no types)
                    Section::make('Shows for')
                        ->visible(fn ($livewire) => (bool) static::service($livewire)?->serviceTypes()->exists())
                        ->schema([
                            Select::make('serviceTypes')           // saves through serviceTypes() (the sticker link, logged)
                                ->hiddenLabel()
                                ->multiple()                       // pick as many types as needed (shown as chips)
                                ->relationship('serviceTypes', 'name', modifyQueryUsing: fn (Builder $query, $livewire, ?Model $record) => static::stickerQuery($query, $livewire, $record))
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record->name . ($record->is_active ? '' : ' (switched off)'))
                                ->preload()                        // load the list straight away (it's short)
                                ->placeholder('All services types')
                                ->helperText('Empty = shows for all types.'),
                        ]),

                    // BLOCK 4a — number settings (only for Number)
                    Section::make('Number settings')
                        ->visible(fn (Get $get) => $get('kind') === 'number')
                        ->schema([
                            TextInput::make('unit')
                                ->label('Unit')                    // shown next to the box
                                ->maxLength(30)
                                ->placeholder('sq ft'),            // grey example inside the box
                            Toggle::make('allow_na')
                                ->label('Allow N/A')               // show an N/A tick to the customer
                                ->helperText('Customer can tick N/A instead of typing a number.'),
                        ]),
                ]),

                // BLOCK 4b — the options table INSIDE the form (only for Dropdown / Checklist)
                Section::make('Options')
                    ->visible(fn (Get $get) => in_array($get('kind'), ['dropdown', 'checklist']))
                    ->schema([
                        Repeater::make('options')
                            ->hiddenLabel()                        // the block title is enough
                            ->relationship()                       // rows = ServiceQuestion::options(); saved only when Save is clicked
                            ->orderColumn('sort_order')            // drag ⇅ to reorder, saved as position
                            ->table([                              // show rows as a table with these headers
                                TableColumn::make('Option')->markAsRequired(),
                                TableColumn::make('Shows for'),
                                TableColumn::make('Specify box')->width('110px'),
                                TableColumn::make('Active')->width('80px'),
                            ])
                            ->schema([                             // one field per column, in the same order
                                TextInput::make('label')
                                    ->hiddenLabel()                // the column header is the label
                                    ->required()                   // can't be empty
                                    ->maxLength(150)
                                    ->distinct(),                  // no two rows with the same name
                                Select::make('serviceTypes')       // option stickers (logged through OptionSticker)
                                    ->hiddenLabel()
                                    ->multiple()                   // pick as many types as needed
                                    ->relationship('serviceTypes', 'name', modifyQueryUsing: fn (Builder $query, $livewire, ?Model $record) => static::stickerQuery($query, $livewire, $record))  // CHANGED: no switched-off types
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name . ($record->is_active ? '' : ' (switched off)'))
                                    ->preload()                    // load the list straight away (it's short)
                                    ->placeholder('All types'),    // empty = shows for all types
                                Toggle::make('asks_specify')
                                    ->hiddenLabel(),               // on = "Please specify" box for the customer
                                Toggle::make('is_active')
                                    ->hiddenLabel()
                                    ->default(true),               // new options start switched on
                            ])
                            ->minItems(1)                          // at least one option before saving
                            ->addActionLabel('Add option')         // button under the table
                            ->deleteAction(fn (Action $action) => $action
                                ->visible(fn (array $arguments): bool =>
                                    ! str_starts_with($arguments['item'] ?? '', 'record-')   // unsaved rows: always removable
                                    || auth()->user()->can('master_data.delete'))),          // saved rows: only with master_data.delete
                    ]),
            ]);
    }
}
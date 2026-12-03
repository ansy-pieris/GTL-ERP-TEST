<?php

namespace App\Filament\Resources\Enquiries\Schemas;               // where this class lives

use App\Models\PackagingType;                                     // packaging lookups (Please specify)
use App\Models\Service;                                           // services list + period units
use App\Models\ServiceQuestion;                                   // type hint for one question
use App\Support\EnquiryBlocks;                                    // the brain: which questions / options apply
use Filament\Forms\Components\Checkbox;                           // single tick box (N/A)
use Filament\Forms\Components\CheckboxList;                       // tick boxes (checklists, activities)
use Filament\Forms\Components\DatePicker;                         // date picker (required from)
use Filament\Forms\Components\Radio;                              // visible round choices (the period choice)
use Filament\Forms\Components\Repeater;                           // "add another" list (blocks, cargo rows)
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Forms\Components\TextInput;                          // text / number box
use Filament\Forms\Components\Textarea;                           // multi-line text box
use Filament\Forms\Components\Toggle;                             // on/off switch ("Do you need any additional services?")
use Filament\Schemas\Components\Fieldset;                         // a titled group (question sections)
use Filament\Schemas\Components\FusedGroup;                       // several inputs joined into one box (number + unit)
use Filament\Schemas\Components\Grid;                             // puts fields side by side
use Filament\Schemas\Components\Group;                            // groups fields
use Filament\Schemas\Components\Section;                          // the outer box
use Filament\Schemas\Components\Utilities\Get;                    // reads another field's current value
use Filament\Schemas\Components\Utilities\Set;                    // puts a value into another field

// The "Services needed" box: one block per service, each built from Master Data (used by BOTH the staff and the public form)
class ServiceBlocksSection
{
    // The outer box with its list of blocks
    public static function make(): Section
    {
        return Section::make('Services needed')                   // the box title
            ->schema([
                Repeater::make('blocks')                          // one item = one service block
                    ->hiddenLabel()                               // the box title is enough
                    ->schema(static::blockSchema())               // the fields of ONE block
                    ->minItems(1)                                 // at least one service
                    ->defaultItems(1)                             // start with one empty block
                    ->addActionLabel('Add another service')       // button under the blocks
                    ->collapsible()                               // fold blocks to keep it tidy
                    ->itemLabel(function (array $state): ?string {   // block title, e.g. "Warehouse rent — Ambient"
                        $service = EnquiryBlocks::service($state['service_id'] ?? null);   // the picked service (cached)
                        if (! $service) return 'New service';     // nothing picked yet
                        $type = $service->serviceTypes->firstWhere('id', (int) ($state['service_type_id'] ?? 0));   // the picked type, if any
                        return $service->name . ($type ? " — {$type->name}" : '');          // "Service — Type"
                    }),
            ]);
    }

    // Helper: does this service offer "Ongoing" or "One-off"?
    protected static function hasPeriodChoice(?Service $s): bool
    {
        return (bool) ($s && ($s->allows_ongoing || $s->allows_one_off));   // true if at least one is switched on
    }

    // The fields of ONE block, top to bottom
    protected static function blockSchema(): array
    {
        return [
            // ROW 1 — service + type
            Grid::make(2)->schema([
                // Service — changing it resets the block (with EMPTY lists ready for the tick boxes)
                Select::make('service_id')
                    ->label('Service')
                    ->options(fn () => Service::active()->pluck('name', 'id'))   // only switched-on services
                    ->required()                                  // must pick one
                    ->live()                                      // redraw the block when it changes
                    ->afterStateUpdated(function (?string $state, Set $set) {
                        $set('service_type_id', null);                                      // clear the type
                        $set('answers', EnquiryBlocks::blankAnswers($state, null));         // empty checklists ready
                        $set('activities', []);                                             // empty list ready
                        $set('vas', []);                                                    // empty VAS list ready
                        $set('period_kind', 'fixed');                                       // back to "For a set period"
                        $units = EnquiryBlocks::service($state)?->period_units ?? [];       // the units this service allows
                        $set('period_unit', count($units) === 1 ? $units[0] : null);       // only one unit → fill it in
                    }),

                // Type — only if the service has types; changing it resets the answers (with empty checklists ready)
                Select::make('service_type_id')
                    ->label('Type')
                    ->options(fn (Get $get) => EnquiryBlocks::service($get('service_id'))
                        ?->serviceTypes->where('is_active', true)->sortBy('sort_order')->pluck('name', 'id') ?? [])   // active types, in order
                    ->required(fn (Get $get) => EnquiryBlocks::hasTypes(EnquiryBlocks::service($get('service_id'))))   // required only if types exist
                    ->visible(fn (Get $get) => EnquiryBlocks::hasTypes(EnquiryBlocks::service($get('service_id'))))    // hidden if none
                    ->live()                                      // redraw the questions when it changes
                    ->afterStateUpdated(fn (?string $state, Get $get, Set $set) =>
                        $set('answers', EnquiryBlocks::blankAnswers($get('service_id'), $state))),   // fresh answers for this type
            ]),

            // ROW 2 — the period choice (visible), required from, and how long
            Grid::make(2)
                ->visible(fn (Get $get) => filled($get('service_id')))   // only after a service is picked
                ->schema([
                    // The period choice — VISIBLE round choices with a short explanation each (only if Ongoing / One-off is allowed)
                    Radio::make('period_kind')
                        ->label(fn (Get $get) => EnquiryBlocks::service($get('service_id'))?->period_label ?? 'Period')  // e.g. "Contract period"
                        ->options(fn (Get $get) => array_filter([ // array_filter drops the choices this service doesn't allow
                            'fixed'   => 'For a set period',
                            'ongoing' => EnquiryBlocks::service($get('service_id'))?->allows_ongoing ? 'Ongoing' : null,
                            'one_off' => EnquiryBlocks::service($get('service_id'))?->allows_one_off ? 'One-off' : null,
                        ]))
                        ->descriptions([                          // the small explanation under each choice
                            'fixed'   => 'You know how long, e.g. 12 months.',
                            'ongoing' => 'No end date — it continues until you tell us to stop.',
                            'one_off' => 'A single job, done once.',
                        ])
                        ->default('fixed')                        // starts on "For a set period"
                        ->required()                              // one must be chosen
                        ->live()                                  // show / hide "How long?" straight away
                        ->columns(3)                              // side by side on wide screens (stacks on phones)
                        ->columnSpanFull()                        // takes the whole row
                        ->visible(fn (Get $get) => (bool) EnquiryBlocks::service($get('service_id'))?->asks_period
                            && static::hasPeriodChoice(EnquiryBlocks::service($get('service_id')))),   // only if there's a real choice

                    // Required from — Filament's calendar, shown like "01 Jan 2027"
                    DatePicker::make('required_from')
                        ->label('Required from')
                        ->native(false)                           // Filament's calendar, not the browser's plain box
                        ->displayFormat('d M Y')                  // e.g. 01 Jan 2027
                        ->closeOnDateSelection()                  // closes as soon as a date is clicked
                        ->required(),                             // must pick a date

                    // How long — ONE joined box: [ 12 | Months ]  (only for "For a set period")
                    FusedGroup::make([
                        TextInput::make('period_value')
                            ->placeholder('e.g. 12')              // grey example inside the box
                            ->numeric()                           // numbers only
                            ->integer()                           // whole numbers only
                            ->minValue(1)                         // at least 1
                            ->required(),                         // can't be empty
                        Select::make('period_unit')
                            ->placeholder('Unit')                 // grey hint inside the dropdown
                            ->options(fn (Get $get) => collect(EnquiryBlocks::service($get('service_id'))?->period_units ?? [])
                                ->mapWithKeys(fn ($u) => [$u => Service::PERIOD_UNITS[$u] ?? $u])->all())   // e.g. months => Months
                            ->required(),                         // must pick a unit
                    ])
                        ->label(fn (Get $get) => static::hasPeriodChoice(EnquiryBlocks::service($get('service_id')))
                            ? 'How long?'                         // choices shown above → a short label
                            : (EnquiryBlocks::service($get('service_id'))?->period_label ?? 'Period'))   // no choices → the service's label
                        ->markAsRequired()                        // red * next to the label
                        ->columns(2)                              // number and unit side by side
                        ->visible(fn (Get $get) => (bool) EnquiryBlocks::service($get('service_id'))?->asks_period
                            && ($get('period_kind') ?? 'fixed') === 'fixed'),   // hidden for Ongoing / One-off
                ]),

            // The questions — rebuilt whenever the service or type changes
            Group::make()->schema(fn (Get $get): array => static::questionsGroup($get('service_id'), $get('service_type_id'))),

            // Cargo details — only if the service asks for them
            Fieldset::make('Cargo details')
                ->visible(fn (Get $get) => (bool) EnquiryBlocks::service($get('service_id'))?->asks_cargo_details)   // switch on the service
                ->schema([static::cargoRepeater()])               // the cargo rows
                ->columns(1),                                     // rows take the full width

            // The service's own activities — hidden if the service has none
            CheckboxList::make('activities')
                ->label(fn (Get $get) => EnquiryBlocks::service($get('service_id'))?->code === 'VAS'
                    ? 'What do you need?' : 'What do you need GTL to do?')   // wording depends on the service
                ->options(fn (Get $get) => ($s = EnquiryBlocks::service($get('service_id')))
                    ? EnquiryBlocks::activitiesFor($s)->pluck('name', 'id') : [])   // this service's active activities
                ->default([])                                     // always starts as an empty list
                ->columns(3)                                      // 3 tick boxes per row
                ->visible(fn (Get $get) => ($s = EnquiryBlocks::service($get('service_id')))
                    && EnquiryBlocks::activitiesFor($s)->isNotEmpty()),   // hidden if there are none

            // Additional services (VAS) — folded away behind a switch (not shown in a VAS block itself)
            Toggle::make('wants_vas')
                ->label('Do you need any additional services?')
                ->live()                                          // show / hide the VAS list straight away
                ->dehydrated(false)                               // only used on screen; the ticked VAS items are what's saved
                ->visible(fn (Get $get) => filled($get('service_id'))
                    && EnquiryBlocks::service($get('service_id'))?->code !== 'VAS'
                    && EnquiryBlocks::vasActivities()->isNotEmpty()),   // only if VAS items exist
            CheckboxList::make('vas')
                ->label('Additional services (VAS)')
                ->options(fn () => EnquiryBlocks::vasActivities()->pluck('name', 'id'))   // the VAS service's activities
                ->default([])                                     // always starts as an empty list
                ->columns(3)                                      // 3 tick boxes per row
                ->visible(fn (Get $get) => (bool) $get('wants_vas')
                    && EnquiryBlocks::service($get('service_id'))?->code !== 'VAS'),   // only when the switch is on
        ];
    }

    // CHANGED: the questions for one service + type, grouped by section NAME (not by position)
    protected static function questionsGroup($serviceId, $typeId): array
    {
        $service = EnquiryBlocks::service($serviceId);            // the picked service
        if (! $service) return [];                                // no service picked yet
        if (EnquiryBlocks::hasTypes($service) && blank($typeId)) return [];   // pick a type first

        $buckets = [];                                            // one "bucket" per section: key => [title, fields]

        foreach (EnquiryBlocks::questionsFor($service, $typeId) as $q) {      // questions in the order staff set
            $title = trim((string) $q->section);                  // remove spaces at the start / end
            $key = mb_strtolower($title);                         // "Warehouse Spec" and "warehouse spec" → same key ('' = no section)
            $buckets[$key] ??= ['title' => $title, 'fields' => []];   // first question of this section → new bucket (keeps its spelling)
            $buckets[$key]['fields'][] = static::questionField($q, $typeId);  // add the question to its bucket
        }

        $noSection = $buckets[''] ?? null;                        // questions without a section…
        unset($buckets['']);                                      // …kept aside so they go last

        $groups = [];                                             // the boxes to draw
        foreach ($buckets as $bucket) {                           // in the order each section first appears
            $groups[] = Fieldset::make($bucket['title'])->columns(1)->schema($bucket['fields']);   // ONE box per section, with its heading
        }
        if ($noSection) {
            $groups[] = Grid::make(1)->schema($noSection['fields']);   // no-section questions at the end, no heading
        }

        return $groups;                                           // handed to the Group above
    }

    // ONE question, drawn according to its kind
    protected static function questionField(ServiceQuestion $q, $typeId)
    {
        $path = "answers.{$q->id}";                               // where this answer lives in the block

        // NUMBER: box with the unit inside + an N/A tick (if allowed)
        if ($q->kind === 'number') {
            return Group::make([
                TextInput::make("{$path}.value")
                    ->label($q->label)                            // the question
                    ->numeric()                                   // numbers only
                    ->suffix($q->unit)                            // e.g. "sq ft" inside the box
                    ->helperText($q->help_text)                   // small grey hint
                    ->required(fn (Get $get) => $q->is_required && ! $get("{$path}.na"))   // required unless N/A
                    ->disabled(fn (Get $get) => (bool) $get("{$path}.na")),                // greyed out when N/A
                Checkbox::make("{$path}.na")
                    ->label('N/A')                                // "not applicable"
                    ->live()                                      // grey the box out straight away
                    ->visible($q->allow_na),                      // only if the question allows N/A
            ]);
        }

        // TEXT: free typing, full width
        if ($q->kind === 'text') {
            return Textarea::make("{$path}.value")
                ->label($q->label)                                // the question
                ->rows(2)                                         // 2 lines high
                ->helperText($q->help_text)                       // small grey hint
                ->required($q->is_required)                       // required if staff said so
                ->columnSpanFull();                               // full width
        }

        $options = EnquiryBlocks::optionsFor($q, $typeId);        // the options for this type (option stickers applied)
        $specifyIds = $options->where('asks_specify', true)->pluck('id')->map(fn ($id) => (string) $id)->all();   // options that ask "Please specify"

        // DROPDOWN: pick one (+ Please specify if that option asks for it)
        if ($q->kind === 'dropdown') {
            return Group::make([
                Select::make("{$path}.value")
                    ->label($q->label)                            // the question
                    ->options($options->pluck('label', 'id'))     // the choices
                    ->helperText($q->help_text)                   // small grey hint
                    ->required($q->is_required)                   // required if staff said so
                    ->live(),                                     // show / hide "Please specify" straight away
                TextInput::make("{$path}.specify")
                    ->label('Please specify')
                    ->maxLength(255)                              // keeps it short
                    ->required(fn (Get $get) => in_array((string) $get("{$path}.value"), $specifyIds, true))   // required when that option is picked
                    ->visible(fn (Get $get) => in_array((string) $get("{$path}.value"), $specifyIds, true)),   // shown only then
            ]);
        }

        // CHECKLIST: tick many, full width (+ Please specify if a ticked option asks for it)
        return Group::make([
            CheckboxList::make("{$path}.options")
                ->label($q->label)                                // the question
                ->options($options->pluck('label', 'id'))         // the choices
                ->default([])                                     // always starts as an empty list
                ->helperText($q->help_text)                       // small grey hint
                ->required($q->is_required)                       // at least one tick if required
                ->columns(3)                                      // 3 tick boxes per row
                ->live(),                                         // show / hide "Please specify" straight away
            TextInput::make("{$path}.specify")
                ->label('Please specify')
                ->maxLength(255)                                  // keeps it short
                ->required(fn (Get $get) => (bool) array_intersect((array) $get("{$path}.options"), $specifyIds))   // required when such an option is ticked
                ->visible(fn (Get $get) => (bool) array_intersect((array) $get("{$path}.options"), $specifyIds)),   // shown only then
        ])->columnSpanFull();                                     // full width
    }

    // CHANGED: the cargo rows — Packaging + Quantity on top, the 5 sizes in one row below (every box needs a number or N/A)
    protected static function cargoRepeater(): Repeater
    {
        $sizes = [                                                // field => label shown (CHANGED: quantity first, next to Packaging)
            'quantity' => 'Quantity',
            'length'   => 'Length (cm)',
            'width'    => 'Width (cm)',
            'height'   => 'Height (cm)',
            'weight'   => 'Weight (kg)',
            'volume'   => 'Volume (CBM)',
        ];

        $sizeFields = [];                                         // one small group per box
        foreach ($sizes as $field => $label) {
            $sizeFields[] = Group::make([                         // the box with its N/A tick right underneath
                TextInput::make($field)
                    ->label($label)                               // e.g. "Length (cm)"
                    ->numeric()                                   // numbers only
                    ->minValue(0)                                 // no negative sizes
                    ->integer($field === 'quantity')              // quantity is a whole number
                    ->required(fn (Get $get) => ! $get("{$field}_na"))      // a number OR N/A
                    ->disabled(fn (Get $get) => (bool) $get("{$field}_na")),   // greyed out when N/A
                Checkbox::make("{$field}_na")
                    ->label('N/A')                                // "not applicable"
                    ->live(),                                     // grey the box out straight away
            ]);
        }

        return Repeater::make('cargo')                            // one item = one cargo line
            ->hiddenLabel()                                       // the "Cargo details" title is enough
            ->schema([
                Grid::make(['default' => 2, 'lg' => 5])->schema([   // CHANGED: 2 columns on phones, 5 on laptops
                    Group::make([
                        Select::make('packaging_type_id')
                            ->label('Packaging')
                            ->options(fn (Get $get) => ($s = EnquiryBlocks::service($get('../../service_id')))   // the block's service ("up two levels")
                                ? EnquiryBlocks::packagingFor($s)->pluck('name', 'id') : [])   // this service's active packaging
                            ->required()                          // must pick one
                            ->live(),                             // show / hide "Please specify" straight away
                        TextInput::make('packaging_specify')
                            ->label('Please specify')
                            ->maxLength(255)                      // keeps it short
                            ->required(fn (Get $get) => (bool) PackagingType::find($get('packaging_type_id'))?->asks_specify)   // e.g. "Others"
                            ->visible(fn (Get $get) => (bool) PackagingType::find($get('packaging_type_id'))?->asks_specify),
                    ])->columnSpan(['default' => 2, 'lg' => 4]),   // CHANGED: full width on phones, 4 of 5 columns on laptops
                    ...$sizeFields,                               // Quantity fills the 5th column on line 1; the 5 sizes make line 2
                ]),
            ])
            ->minItems(1)                                         // at least one cargo line
            ->defaultItems(1)                                     // start with one line
            ->addActionLabel('Add row');                          // button under the rows
    }
}
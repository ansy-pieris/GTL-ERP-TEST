<?php

namespace App\Filament\Resources\Enquiries\Schemas;               // where this class lives

use App\Models\Contact;                                           // the contacts dropdown
use App\Models\Currency;                                          // LKR as the starting currency
use App\Models\Customer;                                          // the company search + duplicate warning
use App\Models\Enquiry;                                           // CHANNELS list
use App\Models\EnquirySource;                                     // "How they found us" sources
use Filament\Forms\Components\DatePicker;                         // the "Enquiry received on" date box
use Filament\Forms\Components\FileUpload;                         // attachments
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Textarea;                           // multi-line text box
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Forms\Components\ToggleButtons;                      // [ Existing | New ] switch
use Filament\Infolists\Components\TextEntry;                      // read-only text (shown, not typed)
use Filament\Schemas\Components\Group;                            // groups fields (and can name them together)
use Filament\Schemas\Components\Section;                          // a titled box
use Filament\Schemas\Components\Utilities\Get;                    // reads another field's current value
use Filament\Schemas\Components\Utilities\Set;                    // puts a value into another field
use Filament\Schemas\Schema;                                      // holds the form

// The New / Edit enquiry form
class EnquiryForm
{
    // Helper: "ABC Garments (CUS-0001)", with "(inactive)" if needed
    protected static function customerLabel(Customer $c): string
    {
        return "{$c->company_name} ({$c->customer_code})" . ($c->status === 'inactive' ? ' — inactive' : '');
    }

    // Helper: duplicate warning for a new company name (doesn't block)
    protected static function similarCustomers(?string $name): ?string
    {
        $name = trim((string) $name);                              // remove spaces at the start / end
        if (mb_strlen($name) < 3) return null;                     // too short to compare
        $matches = Customer::where('company_name', 'like', '%' . $name . '%')->limit(3)->get()   // up to 3 similar names
            ->map(fn (Customer $c) => static::customerLabel($c))->join(', ');
        return $matches ? "⚠ Already in the system: {$matches}. Switch to \"Existing company\" if it's the same one." : null;
    }

    // Helper: the "ask for details" setting of a source (none / optional / required)
    protected static function detailsMode(?int $sourceId): string
    {
        return EnquirySource::find($sourceId)?->details_mode ?? 'none';
    }

    // Helper: was the form opened from inside a company? (from step 6d)
    protected static function isPresetCustomer($livewire): bool
    {
        return filled($livewire->presetCustomerId ?? null);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)                                           // boxes one under another, full width
            ->components([

                // BOX 1 — the company
                Section::make('Company')
                    ->schema([
                        // [ Existing company | New company ] — Create only, hidden when the company was preset
                        ToggleButtons::make('company_mode')
                            ->hiddenLabel()
                            ->options(['existing' => 'Existing company', 'new' => 'New company'])
                            ->default('existing')                  // starts on Existing
                            ->inline()                             // side by side
                            ->grouped()                            // joined together like one switch
                            ->live()                               // redraw the form when it changes
                            ->dehydrated()                         // make sure the choice reaches the saving code
                            ->hidden(fn (string $operation, $livewire) => $operation === 'edit' || static::isPresetCustomer($livewire)),

                        // EXISTING: search by company name or code
                        Select::make('customer_id')
                            ->label('Company')
                            ->searchable()                         // type to search
                            ->getSearchResultsUsing(fn (string $search) => Customer::query()
                                ->where('company_name', 'like', "%{$search}%")   // by name…
                                ->orWhere('customer_code', 'like', "%{$search}%")   // …or by code
                                ->orderBy('company_name')          // A to Z
                                ->limit(20)                        // keep the list short
                                ->get()
                                ->mapWithKeys(fn (Customer $c) => [$c->id => static::customerLabel($c)])
                                ->all())
                            ->getOptionLabelUsing(fn ($value) => ($c = Customer::find($value)) ? static::customerLabel($c) : null)   // shows the picked name
                            ->required(fn (Get $get) => $get('company_mode') !== 'new')   // required unless adding a new company
                            ->live()                               // update the contact when it changes
                            ->afterStateUpdated(fn (?string $state, Set $set) => $set('contact_id',   // pick their primary contact
                                Contact::where('customer_id', $state)->where('is_active', true)->where('is_primary', true)->value('id')))
                            ->disabled(fn ($livewire) => static::isPresetCustomer($livewire))     // locked when preset
                            ->dehydrated()                         // still saved even when locked
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('company_mode') !== 'new'),

                        // NEW company: its details (grouped as "new_customer" for the saving code)
                        Group::make()
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('company_mode') === 'new')
                            ->schema([
                                Group::make()->statePath('new_customer')->columns(2)->schema([
                                    TextInput::make('company_name')
                                        ->label('Company name')
                                        ->required()               // can't be empty
                                        ->maxLength(150)           // keeps it short
                                        ->live(onBlur: true)       // check for duplicates when you click out of the box
                                        ->helperText(fn (Get $get) => static::similarCustomers($get('company_name'))),
                                    Select::make('billing_currency_id')
                                        ->label('Billing currency')
                                        ->options(fn () => Currency::active()->pluck('code', 'id'))   // active currencies
                                        ->default(fn () => Currency::where('code', 'LKR')->value('id'))  // starts as LKR
                                        ->required(),              // must pick one
                                    Toggle::make('is_intercompany')
                                        ->label('Intercompany')
                                        ->helperText('A group or related company.')
                                        ->inline(false),           // label above the switch
                                ]),
                            ]),

                        // EDIT: just show the company (an enquiry can't move to another company here)
                        TextEntry::make('company_display')
                            ->label('Company')
                            ->state(fn (?Enquiry $record) => $record?->customer ? static::customerLabel($record->customer) : null)
                            ->visible(fn (string $operation) => $operation === 'edit'),
                    ]),


                // BOX 2 — the contact person
                Section::make('Contact person')
                    ->schema([
                        // [ Pick a person | Add a new person ] — only for an existing company
                        ToggleButtons::make('contact_mode')
                            ->hiddenLabel()
                            ->options(['existing' => 'Pick a person', 'new' => 'Add a new person'])
                            ->default('existing')                  // starts on Pick
                            ->inline()                             // side by side
                            ->grouped()                            // joined together like one switch
                            ->live()                               // redraw the form when it changes
                            ->dehydrated()                         // make sure the choice reaches the saving code
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('company_mode') !== 'new'),

                        // PICK: the company's active contacts, primary first
                        Select::make('contact_id')
                            ->label('Contact person')
                            ->options(function (Get $get, ?Enquiry $record) {
                                $customerId = $record?->customer_id ?? $get('customer_id');   // the enquiry's company (Edit) or the picked one (Create)
                                return Contact::where('customer_id', $customerId)
                                    ->where('is_active', true)     // active only
                                    ->orderByDesc('is_primary')    // ⭐ first
                                    ->orderBy('name')              // then A to Z
                                    ->get()
                                    ->mapWithKeys(fn (Contact $c) => [$c->id => $c->name . ($c->is_primary ? ' ⭐' : '') . ($c->designation ? " — {$c->designation}" : '')])
                                    ->all();
                            })
                            ->required(fn (Get $get, string $operation) => $operation === 'edit' || ($get('company_mode') !== 'new' && $get('contact_mode') !== 'new'))
                            ->visible(fn (Get $get, string $operation) => $operation === 'edit' || ($get('company_mode') !== 'new' && $get('contact_mode') !== 'new')),

                        // ADD: a new person (grouped as "new_contact" for the saving code)
                        Group::make()
                            ->visible(fn (Get $get, string $operation) => $operation === 'create'
                                && ($get('company_mode') === 'new' || $get('contact_mode') === 'new'))
                            ->schema([
                                Group::make()->statePath('new_contact')->columns(2)->schema([
                                    TextInput::make('name')->label('Name')->required()->maxLength(150),           // the person's name
                                    TextInput::make('designation')->label('Designation')->maxLength(100),        // their job title
                                    TextInput::make('phone')->label('Phone')->tel()->maxLength(30)
                                        ->requiredWithout('email') // a phone OR an email is needed
                                        ->validationMessages(['required_without' => 'Enter a phone number or an email.']),
                                    TextInput::make('email')->label('Email')->email()->maxLength(150)
                                        ->requiredWithout('phone') // an email OR a phone is needed
                                        ->validationMessages(['required_without' => 'Enter a phone number or an email.']),
                                ]),
                            ]),
                    ]),

                // BOX 3 — how they found us (asked for a new company; shown for an existing one)
                Section::make('How they found us')
                    ->schema([
                        // NEW company: ask
                        Group::make()
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('company_mode') === 'new')
                            ->schema([
                                Group::make()->statePath('new_customer')->columns(2)->schema([
                                    Select::make('enquiry_source_id')
                                        ->label('Source')
                                        ->options(fn () => EnquirySource::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id'))   // active sources, in order
                                        ->live(),                  // update the details box when it changes
                                    TextInput::make('enquiry_source_details')
                                        ->label('Details')         // e.g. "Referred by Mr. Silva"
                                        ->maxLength(255)
                                        ->visible(fn (Get $get) => static::detailsMode($get('enquiry_source_id')) !== 'none')
                                        ->required(fn (Get $get) => static::detailsMode($get('enquiry_source_id')) === 'required'),
                                ]),
                            ]),

                        // EXISTING company (or Edit): just show what's saved on the company
                        TextEntry::make('found_us_display')
                            ->hiddenLabel()
                            ->state(function (Get $get, ?Enquiry $record) {
                                $customer = $record?->customer ?? Customer::find($get('customer_id'));   // the enquiry's or the picked company
                                if (! $customer) return 'Pick a company first.';
                                $source = $customer->enquirySource?->name;   // e.g. "Exhibition"
                                if (! $source) return 'Not recorded for this company.';
                                return $source . ($customer->enquiry_source_details ? " ({$customer->enquiry_source_details})" : '');
                            })
                            ->visible(fn (Get $get, string $operation) => $operation === 'edit' || $get('company_mode') !== 'new'),
                    ]),

                // BOX 4 — the service blocks (built from Master Data)
                ServiceBlocksSection::make(),

                // BOX 5 — the enquiry itself
                Section::make('Enquiry details')
                    ->columns(2)                                   // 2 fields per row
                    ->schema([
                        Select::make('channel')
                            ->label('Channel')                     // how it reached GTL
                            ->options(collect(Enquiry::CHANNELS)->only(Enquiry::STAFF_CHANNELS)->all())  // not "Online form"
                            ->required(),                          // must pick one
                        DatePicker::make('enquiry_date')           // the day the customer actually asked
                            ->label('Enquiry received on')
                            ->native(false)                        // Filament's calendar, not the browser's plain box
                            ->displayFormat('d M Y')               // e.g. 20 Nov 2026
                            ->closeOnDateSelection()               // closes as soon as a date is clicked
                            ->default(today())                     // starts on today
                            ->maxDate(today())                     // no future dates
                            ->required()                           // must have a date
                            ->helperText('Change it if the enquiry came in earlier than today.'),
                        Textarea::make('remarks')
                            ->label('Remarks')
                            ->rows(3)                              // 3 lines high
                            ->columnSpanFull(),                    // full width
                        Toggle::make('send_confirmation')          // NEW: email the customer a summary after saving
                            ->label('Send confirmation email to customer')
                            ->helperText('Sends the contact person a summary of this enquiry. Only sent if they have an email address.')
                            ->default(true)                        // NEW: on by default
                            ->dehydrated()                         // NEW: reaches the saving code (it's not a database column)
                            ->visibleOn('create')                  // NEW: only when creating (editing never re-sends)
                            ->columnSpanFull(),                    // full width
                    ]),

                // BOX 6 — attachments (stored privately on the server)
                Section::make('Attachments')
                    ->schema([
                        FileUpload::make('attachments')
                            ->hiddenLabel()
                            ->multiple()                           // several files
                            ->maxFiles(10)                         // up to 10
                            ->maxSize(10240)                       // 10 MB each (in KB)
                            ->disk('local')                        // the server's private storage
                            ->directory('enquiry-attachments')     // in its own folder
                            ->visibility('private')                // not reachable from the internet
                            ->storeFileNamesIn('attachment_names') // remember the original file names
                            ->downloadable()                       // download again from the Edit page
                            ->acceptedFileTypes([                  // allowed file types
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'text/csv',
                                'image/jpeg', 'image/png', 'image/webp',
                            ])
                            ->helperText('PDF, Word, Excel, CSV or images — up to 10 files, 10 MB each.'),
                    ]),
            ]);
    }
}
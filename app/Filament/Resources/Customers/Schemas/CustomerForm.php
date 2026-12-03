<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;                                          // STATUSES list + duplicate check
use App\Models\EnquirySource;                                     // NEW: to read the source's "ask for details" setting
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Textarea;                           // multi-line text box
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Schemas\Components\Section;                          // a titled box
use Filament\Schemas\Components\Utilities\Get;                    // reads another field's current value
use Filament\Schemas\Schema;                                      // holds the form
use Illuminate\Database\Eloquent\Builder;                         // used to filter dropdown lists

// The edit / view form for customers (new companies are created through New enquiry in step 6)
class CustomerForm
{
    // Helper: the "ask for details" setting of the picked source (none / optional / required)
    protected static function detailsMode(Get $get): string
    {
        return EnquirySource::find($get('enquiry_source_id'))?->details_mode ?? 'none';
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)                                           // boxes one under another, full width
            ->components([

                // BOX 1 — the company
                Section::make('Company')
                    ->columns(2)                                   // 2 fields per row
                    ->schema([
                        TextInput::make('customer_code')
                            ->label('Customer code')               // CUS-0001
                            ->disabled()                           // read-only
                            ->dehydrated(false)                    // never saved from the form (the system sets it)
                            ->helperText('Given automatically.'),
                        TextInput::make('company_name')
                            ->label('Company name')                // everyday name
                            ->required()
                            ->maxLength(150)
                            ->live(onBlur: true)                   // check for duplicates when you click out of the box
                            ->helperText(function (Get $get, ?Customer $record) {     // duplicate warning (doesn't block)
                                $name = trim((string) $get('company_name'));
                                if (mb_strlen($name) < 3) return null;                // too short to compare
                                $matches = Customer::query()
                                    ->where('company_name', 'like', '%' . $name . '%') // similar names
                                    ->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey())) // ignore itself
                                    ->limit(3)
                                    ->get(['company_name', 'customer_code'])
                                    ->map(fn (Customer $c) => "{$c->company_name} ({$c->customer_code})")
                                    ->join(', ');
                                return $matches ? "⚠ Similar customers already exist: {$matches}" : null;
                            }),
                        Select::make('status')
                            ->label('Status')
                            ->options(Customer::STATUSES)          // Prospect / Customer / Inactive
                            ->required(),
                        Select::make('account_manager_id')
                            ->label('Account manager')             // the GTL user who looks after them
                            ->relationship('accountManager', 'name', modifyQueryUsing: fn (Builder $query) => $query
                                ->where('is_active', true)         // only active users…
                                ->permission('enquiries.create')   // …who can create enquiries (Marketing roles)
                                ->orderBy('name'))
                            ->searchable()                         // type to find
                            ->preload()                            // load the list straight away
                            ->disabled(fn () => ! auth()->user()->can('enquiries.assign'))  // CHANGED: only managers can change it
                            ->helperText('Only a manager can change the account manager.'),
                        Select::make('billing_currency_id')
                            ->label('Billing currency')
                            ->relationship('billingCurrency', 'code', modifyQueryUsing: fn (Builder $query) => $query
                                ->where('is_active', true)         // only switched-on currencies
                                ->orderBy('sort_order'))           // in the order staff set
                            ->required(),
                        Toggle::make('is_intercompany')
                            ->label('Intercompany')                // group or related company
                            ->helperText('A group or related company.')
                            ->inline(false),                       // label above the switch
                    ]),

                // BOX 2 — NEW: how this company first found GTL (asked once, for the company)
                Section::make('How they found us')
                    ->columns(2)
                    ->schema([
                        Select::make('enquiry_source_id')
                            ->label('Source')                      // Referral, Social media…
                            ->relationship('enquirySource', 'name', modifyQueryUsing: fn (Builder $query) => $query
                                ->where('is_active', true)         // only switched-on sources
                                ->orderBy('sort_order'))           // in the order staff set
                            ->live(),                              // update the details box when it changes
                        TextInput::make('enquiry_source_details')
                            ->label('Details')                     // e.g. "Referred by Mr. Silva"
                            ->maxLength(255)
                            ->visible(fn (Get $get) => static::detailsMode($get) !== 'none')    // only if the source asks for details
                            ->required(fn (Get $get) => static::detailsMode($get) === 'required'), // required if the source says so
                    ]),

                // BOX 3 — legal and billing details (folded while Prospect; filled at confirmation)
                Section::make('Registration and billing')
                    ->description('Usually filled in at confirmation.')
                    ->columns(2)
                    ->collapsible()                                // can be folded / unfolded
                    ->collapsed(fn (?Customer $record) => $record?->status === 'prospect')  // CHANGED: folded while Prospect
                    ->schema([
                        TextInput::make('registered_name')->label('Registered name')->maxLength(200),
                        TextInput::make('business_registration_no')->label('Business registration no.')->maxLength(50),
                        TextInput::make('tax_number')->label('VAT / tax number')->maxLength(50),
                        Textarea::make('registered_address')->label('Registered address')->rows(3),
                        Textarea::make('billing_address')->label('Billing address')->rows(3),
                    ]),

                // BOX 4 — notes
                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')->hiddenLabel()->rows(3),   // free notes
                    ]),
            ]);
    }
}
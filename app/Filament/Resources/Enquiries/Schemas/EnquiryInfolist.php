<?php

namespace App\Filament\Resources\Enquiries\Schemas;               // where this class lives

use App\Filament\Resources\Customers\CustomerResource;            // to link to the company's page
use App\Models\Customer;                                          // type hint for the label helper
use App\Models\Enquiry;                                           // CHANNELS and STATUSES lists
use App\Support\CustomerMatcher;                                  // the "possibly the same company" warning
use Filament\Infolists\Components\TextEntry;                      // shows one value
use Filament\Infolists\Components\ViewEntry;                      // shows a part using our own Blade file
use Filament\Schemas\Components\Section;                          // a titled box
use Filament\Schemas\Schema;                                      // holds the page layout
use Filament\Support\Icons\Heroicon;                              // icon list

// The enquiry's View page: read-only boxes (an "infolist")
class EnquiryInfolist
{
    // Helper: "Lanka Tiles (CUS-0004)"
    protected static function customerLabel(?Customer $c): ?string
    {
        return $c ? "{$c->company_name} ({$c->customer_code})" : null;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)                                           // boxes one under another, full width
            ->components([

                // BOX 1 — the enquiry at a glance
                Section::make('Enquiry')
                    ->columns(['default' => 1, 'md' => 3])         // 3 columns on wide screens, 1 on phones
                    ->schema([
                        // Duplicate warning (only for an online enquiry that created a new company with a similar name)
                        TextEntry::make('possible_duplicate')
                            ->label('Check before assigning')
                            ->state(fn (Enquiry $record) => CustomerMatcher::warningFor($record))
                            ->icon(Heroicon::OutlinedExclamationTriangle)   // warning triangle
                            ->color('warning')                     // yellow
                            ->columnSpanFull()                     // full width
                            ->visible(fn (Enquiry $record) => filled(CustomerMatcher::warningFor($record))),
                        TextEntry::make('enquiry_no')->label('Enquiry no.'),   // ENQ-2026-0001
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()                              // coloured pill (same colours as the list)
                            ->formatStateUsing(fn (string $state) => Enquiry::STATUSES[$state] ?? $state)
                            ->color(fn (string $state) => match ($state) {
                                'new'       => 'info',             // blue
                                'quoted'    => 'primary',          // green
                                'follow_up' => 'warning',          // yellow
                                'won'       => 'success',          // green
                                'lost'      => 'danger',           // red
                                default     => 'gray',             // evaluation
                            }),
                        TextEntry::make('channel')
                            ->label('Channel')
                            ->formatStateUsing(fn (string $state) => Enquiry::CHANNELS[$state] ?? $state),   // friendly name
                        TextEntry::make('company')
                            ->label('Company')
                            ->state(fn (Enquiry $record) => static::customerLabel($record->customer))
                            ->url(fn (Enquiry $record) => CustomerResource::getUrl('view', ['record' => $record->customer_id]))  // click to open the company
                            ->color('primary'),                    // green link
                        TextEntry::make('contact.name')
                            ->label('Contact person')
                            ->placeholder('—'),                    // shown when empty
                        TextEntry::make('contact_details')
                            ->label('Phone / email')
                            ->state(fn (Enquiry $record) => collect([$record->contact?->phone, $record->contact?->email])->filter()->join(' · ') ?: null)
                            ->placeholder('—'),
                        TextEntry::make('responsible.name')
                            ->label('Responsible')
                            ->placeholder('Unassigned')            // shown when nobody is responsible
                            ->color(fn (Enquiry $record) => $record->responsible_id ? null : 'danger'),   // red when Unassigned
                        TextEntry::make('creator.name')
                            ->label('Entered by')
                            ->placeholder('Online form'),          // nobody entered it = it came in online
                        TextEntry::make('enquiry_date')            // CHANGED: the day the customer actually asked
                            ->label('Received on')
                            ->date('d M Y'),                       // e.g. 20 Nov 2026
                        TextEntry::make('created_at')              // NEW: when it was typed into the system
                            ->label('Entered on')
                            ->dateTime('d M Y, H:i'),              // e.g. 01 Dec 2026, 14:05
                        TextEntry::make('customer.accountManager.name')
                            ->label('Account manager')
                            ->placeholder('Unassigned'),           // shown when the company has none
                        TextEntry::make('found_us')
                            ->label('How they found us')
                            ->state(function (Enquiry $record) {
                                $c = $record->customer;            // the enquiry's company
                                if (! $c?->enquirySource) return null;   // none recorded
                                return $c->enquirySource->name . ($c->enquiry_source_details ? " ({$c->enquiry_source_details})" : '');
                            })
                            ->placeholder('Not recorded'),
                    ]),

                // BOX 2 — the service blocks, drawn by our own Blade file
                Section::make('Services needed')
                    ->schema([
                        ViewEntry::make('services')
                            ->hiddenLabel()
                            ->view('filament.enquiries.service-blocks'),   // resources/views/filament/enquiries/service-blocks.blade.php
                    ]),

                // BOX 3 — remarks (hidden if empty)
                Section::make('Remarks')
                    ->visible(fn (Enquiry $record) => filled($record->remarks))
                    ->schema([
                        TextEntry::make('remarks')->hiddenLabel(),  // the remarks text
                    ]),

                // BOX 4 — attachments (hidden if none), drawn by our own Blade file
                Section::make('Attachments')
                    ->visible(fn (Enquiry $record) => ! empty($record->attachments))
                    ->schema([
                        ViewEntry::make('files')
                            ->hiddenLabel()
                            ->view('filament.enquiries.attachments'),      // resources/views/filament/enquiries/attachments.blade.php
                    ]),
            ]);
    }
}
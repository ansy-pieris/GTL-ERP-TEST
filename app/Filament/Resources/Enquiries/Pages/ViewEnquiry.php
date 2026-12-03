<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use App\Models\Enquiry;                                           // the enquiry on this page
use App\Models\User;                                              // the people to assign
use Filament\Actions\Action;                                      // a custom button (Assign)
use Filament\Actions\EditAction;                                  // "Edit" button
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Forms\Components\Toggle;                             // on/off switch
use Filament\Notifications\Notification;                          // the green message
use Filament\Resources\Pages\ViewRecord;                          // ready-made view page
use Filament\Support\Icons\Heroicon;                              // icon list

// The enquiry's View page — with Assign (managers) and Edit (when allowed)
class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    // Buttons at the top
    protected function getHeaderActions(): array
    {
        return [
            // ASSIGN / CHANGE RESPONSIBLE — managers only
            Action::make('assign')
                ->label(fn (Enquiry $record) => $record->responsible_id ? 'Change responsible' : 'Assign')
                ->icon(Heroicon::OutlinedUserPlus)
                ->visible(fn (Enquiry $record) => auth()->user()->can('assign', $record))   // the policy's "assign" rule
                ->modalHeading(fn (Enquiry $record) => "Who should handle {$record->enquiry_no}?")
                ->fillForm(function (Enquiry $record) {                                     // what the pop-up starts with
                    $manager = $record->customer?->accountManager;
                    return [
                        'responsible_id' => $record->responsible_id                         // the current one…
                            ?? ($manager?->is_active ? $manager->id : null),                // …or suggest the account manager
                        'make_account_manager' => blank($record->customer?->account_manager_id),  // ticked if the company has none
                    ];
                })
                ->schema([
                    Select::make('responsible_id')
                        ->label('Responsible')
                        ->options(fn () => User::where('is_active', true)                    // active users…
                            ->permission('enquiries.create')                                 // …who can handle enquiries
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->required(),
                    Toggle::make('make_account_manager')
                        ->label(fn (Enquiry $record) => "Also make them the account manager of {$record->customer?->company_name}")
                        ->helperText('Usually ticked for a new company that has no account manager yet.'),
                ])
                ->action(function (Enquiry $record, array $data) {                          // on Save
                    $record->update(['responsible_id' => $data['responsible_id']]);         // logged automatically
                    if (! empty($data['make_account_manager'])) {
                        $record->customer?->update(['account_manager_id' => $data['responsible_id']]);  // logged automatically
                    }
                    Notification::make()->title('Responsible updated')->success()->send();
                }),

            // EDIT — only shown when allowed (responsible person or manager, before Quoted)
            EditAction::make(),
        ];
    }
}
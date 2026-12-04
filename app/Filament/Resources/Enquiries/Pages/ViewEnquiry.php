<?php

namespace App\Filament\Resources\Enquiries\Pages;                 // where this page lives

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use App\Models\Enquiry;                                           // the enquiry on this page
use App\Models\User;                                              // the people to assign
use Filament\Actions\Action;                                      // a custom button (Assign)
use Filament\Actions\EditAction;                                  // "Edit" button
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Notifications\Notification;                          // the green message
use Filament\Resources\Pages\ViewRecord;                          // ready-made view page
use Filament\Support\Icons\Heroicon;                              // icon list

// The enquiry's View page — with Assign (managers) and Edit (when allowed)
class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    // NEW: the people both dropdowns offer — active users who can handle enquiries, A to Z
    protected static function staffOptions(?int $alsoInclude = null): array
    {
        $options = User::where('is_active', true)                 // active users…
            ->permission('enquiries.create')                      // …who can handle enquiries
            ->orderBy('name')                                     // A to Z
            ->pluck('name', 'id')                                 // id => name
            ->all();

        if ($alsoInclude && ! isset($options[$alsoInclude])) {    // the person currently picked isn't in the list (e.g. switched off)…
            $name = User::whereKey($alsoInclude)->value('name');  // …look up their name…
            if ($name) {
                $options[$alsoInclude] = "{$name} (inactive)";    // …and still show it, so the dropdown never shows a bare number
            }
        }

        return $options;                                          // handed to the dropdown
    }

    // Buttons at the top
    protected function getHeaderActions(): array
    {
        return [
            // ASSIGN / CHANGE RESPONSIBLE — managers only
            Action::make('assign')
                ->label(fn (Enquiry $record) => $record->responsible_id ? 'Change responsible' : 'Assign')   // button text depends on the state
                ->icon(Heroicon::OutlinedUserPlus)                                          // person-with-plus icon
                ->visible(fn (Enquiry $record) => auth()->user()->can('assign', $record))   // the policy's "assign" rule
                ->modalHeading(fn (Enquiry $record) => "Who should handle {$record->enquiry_no}?")   // pop-up title
                ->fillForm(function (Enquiry $record) {                                     // what the pop-up starts with
                    $manager = $record->customer?->accountManager;                          // the customer's current account manager (if any)
                    return [
                        'responsible_id' => $record->responsible_id                         // the current responsible person…
                            ?? ($manager?->is_active ? $manager->id : null),                // …or suggest the account manager
                        'account_manager_id' => $record->customer?->account_manager_id,     // CHANGED: the current account manager (empty if none)
                    ];
                })
                ->schema([
                    // Who follows up THIS enquiry
                    Select::make('responsible_id')
                        ->label('Responsible person')
                        ->options(fn (Enquiry $record) => static::staffOptions($record->responsible_id))   // anyone in Marketing, including yourself
                        ->searchable()                                                      // type to find a name
                        ->required()                                                        // must pick someone
                        ->helperText('Who follows up this enquiry. You can pick yourself.'),

                    // NEW: the customer's account manager — pick anyone (replaces the old switch)
                    Select::make('account_manager_id')
                        ->label('Account manager')
                        ->options(fn (Enquiry $record) => static::staffOptions($record->customer?->account_manager_id))   // same people list
                        ->searchable()                                                      // type to find a name
                        ->placeholder('No account manager yet')                             // shown when the customer has none
                        ->helperText(fn (Enquiry $record) => "This changes the account manager for the whole of {$record->customer?->company_name}, not just this enquiry."),
                ])
                ->action(function (Enquiry $record, array $data) {                          // on Save
                    $record->update(['responsible_id' => $data['responsible_id']]);         // logged automatically

                    $customer = $record->customer;                                          // the enquiry's company
                    $newManager = $data['account_manager_id'] ?? null;                      // what the manager picked
                    $managerChanged = $customer                                             // CHANGED: only when a person is picked…
                        && filled($newManager)
                        && (int) $newManager !== (int) $customer->account_manager_id;       // …and it's a different person

                    if ($managerChanged) {
                        $customer->update(['account_manager_id' => $newManager]);           // logged automatically on the customer
                    }

                    Notification::make()
                        ->title($managerChanged ? 'Responsible and account manager updated' : 'Responsible updated')   // says exactly what was saved
                        ->success()                                                         // green
                        ->send();
                }),

            // EDIT — only shown when allowed (responsible person or manager, before Quoted)
            EditAction::make(),
        ];
    }
}
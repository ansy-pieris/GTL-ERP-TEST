<?php

namespace App\Filament\Resources\Enquiries\Pages;                 // where this page lives

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use App\Models\Contact;                                           // to move the contact people
use App\Models\Customer;                                          // the companies we move between
use App\Models\Enquiry;                                           // the enquiry on this page
use App\Models\User;                                              // the people to assign
use App\Support\CustomerMatcher;                                  // finds similar company names (the duplicate warning)
use Filament\Actions\Action;                                      // a custom button (Assign, Move, Not a duplicate)
use Filament\Actions\EditAction;                                  // "Edit" button
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Notifications\Notification;                          // the green / red message
use Filament\Resources\Pages\ViewRecord;                          // ready-made view page
use Filament\Support\Icons\Heroicon;                              // icon list
use Illuminate\Support\Facades\DB;                                // all-or-nothing database work

// The enquiry's View page — with Move / Not a duplicate / Assign (managers) and Edit (when allowed)
class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    // The people both Assign dropdowns offer — active users who can handle enquiries, A to Z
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

    // How a company is named in the Move dropdown, e.g. "ABC (Pvt) Ltd (CUS-0004)"
    protected static function customerLabel(Customer $customer): string
    {
        return "{$customer->company_name} ({$customer->customer_code})";
    }

    // NEW: one rule for both duplicate buttons — a manager, and the duplicate warning is showing
    protected static function isPossibleDuplicate(Enquiry $record): bool
    {
        return auth()->user()->can('assign', $record)             // managers only
            && CustomerMatcher::warningFor($record) !== null;     // the warning is showing
    }

    // Buttons at the top
    protected function getHeaderActions(): array
    {
        return [
            // MOVE TO EXISTING COMPANY — only when the duplicate warning shows, managers only
            Action::make('moveToCustomer')
                ->label('Move to existing company')
                ->icon(Heroicon::OutlinedArrowsRightLeft)                                   // two-arrows icon
                ->color('warning')                                                          // yellow, like the warning it fixes
                ->visible(fn (Enquiry $record) => static::isPossibleDuplicate($record))     // CHANGED: uses the shared rule
                ->modalHeading('Move to an existing company')                               // pop-up title
                ->modalDescription(fn (Enquiry $record) => "This moves {$record->enquiry_no} and its contact person to the company you pick, "
                    . "then deletes the duplicate {$record->customer?->company_name}. The enquiry keeps its number, services and files.")
                ->modalSubmitActionLabel('Move')                                            // the pop-up's main button
                ->schema([
                    Select::make('target_customer_id')
                        ->label('Existing company')
                        ->options(fn (Enquiry $record) => CustomerMatcher::similarTo($record->customer?->company_name, $record->customer_id, 10)
                            ->mapWithKeys(fn (Customer $c) => [$c->id => static::customerLabel($c)])
                            ->all())                                                        // the similar companies, listed first
                        ->searchable()                                                      // type to find any other company
                        ->getSearchResultsUsing(fn (string $search, Enquiry $record) => Customer::query()
                            ->whereKeyNot($record->customer_id)                             // never the duplicate itself
                            ->where(fn ($q) => $q
                                ->where('company_name', 'like', "%{$search}%")              // by name…
                                ->orWhere('customer_code', 'like', "%{$search}%"))          // …or by code (CUS-0004)
                            ->orderBy('company_name')                                       // A to Z
                            ->limit(20)                                                     // keep the list short
                            ->get()
                            ->mapWithKeys(fn (Customer $c) => [$c->id => static::customerLabel($c)])
                            ->all())
                        ->getOptionLabelUsing(fn ($value) => ($c = Customer::find($value)) ? static::customerLabel($c) : null)   // shows the picked name
                        ->required()                                                        // must pick one
                        ->helperText('Similar companies are listed first. Type to search for any other.'),
                ])
                ->action(function (Enquiry $record, array $data) {                          // on Move
                    $duplicate = $record->customer;                                         // the company the online form just created
                    $target = Customer::find($data['target_customer_id']);                  // the existing company

                    // Safety: only an empty duplicate (just this enquiry) may be merged and deleted
                    if (! $duplicate || ! $target || $target->is($duplicate) || $duplicate->enquiries()->count() > 1) {
                        Notification::make()
                            ->title("Can't move this enquiry")
                            ->body('That company has other enquiries, so it may not be a duplicate. Please check it by hand.')
                            ->danger()                                                      // red
                            ->send();
                        return;
                    }

                    DB::transaction(function () use ($record, $duplicate, $target) {        // all or nothing
                        $fromLabel = static::customerLabel($duplicate);                     // remember the names for the log…
                        $toLabel = static::customerLabel($target);                          // …before anything changes
                        $targetHasMain = $target->contacts()->where('is_primary', true)->exists();   // does the existing company already have a ⭐?

                        // 1. The enquiry moves to the existing company
                        $record->update(['customer_id' => $target->id]);                    // logged automatically

                        // 2. The contacts move too — without stealing the existing ⭐
                        foreach ($duplicate->contacts()->get() as $contact) {
                            /** @var Contact $contact */
                            $contact->customer_id = $target->id;                            // now works for the existing company
                            if ($targetHasMain) {
                                $contact->is_primary = false;                               // a normal contact there (the ⭐ stays where it is)
                            }
                            $contact->save();                                               // logged automatically
                            $targetHasMain = $targetHasMain || $contact->is_primary;        // if they became the ⭐, the next one won't
                        }

                        // 3. Keep "How they found us" if the existing company doesn't have one
                        if (blank($target->enquiry_source_id) && filled($duplicate->enquiry_source_id)) {
                            $target->update([
                                'enquiry_source_id'      => $duplicate->enquiry_source_id,
                                'enquiry_source_details' => $duplicate->enquiry_source_details,
                            ]);                                                             // logged automatically
                        }

                        // 4. The duplicate is now empty → delete it
                        $duplicate->delete();                                               // logged automatically

                        // 5. Clear notes in the activity log
                        activity('enquiries')
                            ->performedOn($record)
                            ->event('moved')
                            ->log("Moved from {$fromLabel} (duplicate, deleted) to {$toLabel}");
                        activity('customers')
                            ->performedOn($target)
                            ->event('merged')
                            ->log("Received {$record->enquiry_no} and its contact from the duplicate {$fromLabel}");
                    });

                    Notification::make()
                        ->title('Enquiry moved')
                        ->body("{$record->enquiry_no} now belongs to {$target->company_name}.")
                        ->success()                                                         // green
                        ->send();

                    $this->redirect(static::getResource()::getUrl('view', ['record' => $record]));   // reload: the warning disappears
                }),

            // NEW: NOT A DUPLICATE — a manager confirms it's a different company; the warning goes away for good
            Action::make('notDuplicate')
                ->label('Not a duplicate')
                ->icon(Heroicon::OutlinedCheckBadge)                                        // tick-badge icon
                ->color('gray')                                                             // quiet grey, next to the yellow Move
                ->visible(fn (Enquiry $record) => static::isPossibleDuplicate($record))     // same rule as Move
                ->requiresConfirmation()                                                    // "Are you sure?" first
                ->modalHeading('Confirm this is a different company')                       // pop-up title
                ->modalDescription(fn (Enquiry $record) => "{$record->customer?->company_name} will be kept as its own company, "
                    . 'and this warning won\'t show again for it.')
                ->modalSubmitActionLabel('Yes, different company')                          // the pop-up's main button
                ->action(function (Enquiry $record) {                                       // on confirm
                    $customer = $record->customer;                                          // the company the online form created
                    $warning = CustomerMatcher::warningFor($record);                        // remember what it looked like (for the log)

                    $customer->forceFill([                                                  // write the 2 new columns directly
                        'not_duplicate_confirmed_at' => now(),                              // when
                        'not_duplicate_confirmed_by' => auth()->id(),                       // who
                    ])->save();

                    activity('customers')                                                   // a clear note in the company's log
                        ->performedOn($customer)
                        ->event('not_duplicate')
                        ->log('Confirmed not a duplicate. ' . str_replace('Possibly the same as', 'Was flagged as similar to', (string) $warning));

                    Notification::make()
                        ->title('Marked as a different company')
                        ->success()                                                         // green
                        ->send();

                    $this->redirect(static::getResource()::getUrl('view', ['record' => $record]));   // reload: the warning and buttons disappear
                }),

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
                        'account_manager_id' => $record->customer?->account_manager_id,     // the current account manager (empty if none)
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

                    // The customer's account manager — pick anyone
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
                    $managerChanged = $customer                                             // only when a person is picked…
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
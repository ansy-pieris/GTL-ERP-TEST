<?php

namespace App\Filament\Resources\Enquiries\Pages;                 // where this page lives

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use App\Support\EnquiryBlocks;                                    // loads and saves the service blocks
use Filament\Actions\DeleteAction;                                // "Delete enquiry" button (Super Admin)
use Filament\Resources\Pages\EditRecord;                          // ready-made edit page
use Illuminate\Database\Eloquent\Model;                           // type hint for the saving code
use Illuminate\Support\Arr;                                       // picks only the fields we allow
use Illuminate\Support\Facades\DB;                                // all-or-nothing database work

// The "Edit enquiry" page — only for the responsible person or a manager, and only until it's Quoted
class EditEnquiry extends EditRecord
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    // Buttons at the top
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()                                  // only shown if the policy allows (enquiries.delete = Super Admin)
                ->label('Delete enquiry')
                ->modalHeading('Delete this enquiry?')
                ->modalDescription('This permanently deletes the enquiry, its services and its attachments. Use it only for test data or real mistakes.'),
        ];
    }

    // When the page opens — put the saved blocks into the form, so they appear filled in
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['blocks'] = EnquiryBlocks::toState($this->getRecord());   // the saved services, answers and cargo
        return $data;
    }

    // When Save is clicked — the enquiry's own fields, then the blocks, all or nothing
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $record->update(Arr::only($data, ['contact_id', 'channel', 'enquiry_date', 'remarks', 'attachments', 'attachment_names']));  // CHANGED: + enquiry_date
            EnquiryBlocks::save($record, $data['blocks'] ?? []);  // rewrite the blocks from the screen

            activity('enquiries')                                 // one log line instead of one per answer
                ->performedOn($record)
                ->event('updated')
                ->log('Services updated');

            return $record;
        });
    }

    // The green message after Save
    protected function getSavedNotificationTitle(): ?string
    {
        return "Enquiry {$this->getRecord()->enquiry_no} saved";
    }
}
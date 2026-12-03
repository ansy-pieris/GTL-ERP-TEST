<?php

namespace App\Filament\Resources\Services\Resources\ServiceQuestions\Pages;

use App\Filament\Resources\Services\Resources\ServiceQuestions\ServiceQuestionResource;  // the resource this page belongs to
use App\Models\ServiceQuestion;                                  // type hint for the delete
use Filament\Actions\DeleteAction;                               // NEW: ready-made delete button
use Filament\Resources\Pages\EditRecord;                         // Filament's ready-made "edit" page
use Illuminate\Support\Facades\DB;                               // NEW: all-or-nothing database work

// The "Edit question" page — question and options are saved together with one Save
class EditServiceQuestion extends EditRecord
{
    protected static string $resource = ServiceQuestionResource::class;  // belongs to the question pages

    // NEW: the green message after saving
    protected function getSavedNotificationTitle(): ?string
    {
        return $this->getRecord()->hasOptions() ? 'Question and options saved' : 'Question saved';
    }

    // Buttons at the top of the page
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()                                  // only shown if the policy allows delete (master_data.delete)
                ->label('Delete question')
                ->modalHeading('Delete this question?')
                ->modalDescription('This permanently deletes the question and all its options. Use it only for mistakes. To retire a question, switch it off instead.')
                ->using(fn (ServiceQuestion $record): bool => DB::transaction(function () use ($record) {   // all or nothing
                    $record->options->each->delete();             // options first (the database blocks deleting a question that has options)
                    return $record->delete();                     // then the question (its stickers go automatically)
                })),
        ];
    }
}
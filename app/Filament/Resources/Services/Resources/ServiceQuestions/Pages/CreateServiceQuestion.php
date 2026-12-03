<?php

namespace App\Filament\Resources\Services\Resources\ServiceQuestions\Pages;

use App\Filament\Resources\Services\Resources\ServiceQuestions\ServiceQuestionResource;  // the resource this page belongs to
use Filament\Resources\Pages\CreateRecord;                       // Filament's ready-made "create" page

// The "Add question" page — question and options are saved together with one Save
class CreateServiceQuestion extends CreateRecord
{
    protected static string $resource = ServiceQuestionResource::class;  // belongs to the question pages

    protected static bool $canCreateAnother = false;              // one question at a time, then back to the list

    // NEW: the green message after saving
    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->getRecord()->hasOptions() ? 'Question and options saved' : 'Question saved';
    }

    // NEW: after saving, go back to the Questions tab
    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl();                           // no page name = the list (the Questions tab)
    }
}
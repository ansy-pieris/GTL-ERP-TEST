<?php

namespace App\Filament\Resources\Services\Resources\ServiceQuestions;    // questions live inside the Services folder

use App\Filament\Resources\Services\Resources\ServiceQuestions\Pages\CreateServiceQuestion;      // "Add question" page
use App\Filament\Resources\Services\Resources\ServiceQuestions\Pages\EditServiceQuestion;        // "Edit question" page
use App\Filament\Resources\Services\Resources\ServiceQuestions\Schemas\ServiceQuestionForm;      // blocks 1–4
use App\Filament\Resources\Services\ServiceResource;              // the parent (questions live inside a service)
use App\Models\ServiceQuestion;                                   // the model these pages are for
use Filament\Resources\Resource;                                  // base resource class
use Filament\Schemas\Schema;                                      // form container

// The pages for one enquiry form question — nested inside a service
class ServiceQuestionResource extends Resource
{
    protected static ?string $model = ServiceQuestion::class;     // pages for the service_questions table

    protected static ?string $parentResource = ServiceResource::class;  // questions live inside Services

    protected static ?string $recordTitleAttribute = 'label';     // the question's name is used in titles and breadcrumbs

    protected static ?string $modelLabel = 'question';            // buttons say "question", not "service question"

    protected static bool $shouldRegisterNavigation = false;      // no sidebar link — reached through the service

    // The fields come from ServiceQuestionForm (blocks 1–4, including the options table)
    public static function form(Schema $schema): Schema
    {
        return ServiceQuestionForm::configure($schema);
    }

    // CHANGED: nothing attached under the page — options are inside the form now
    public static function getRelations(): array
    {
        return [];
    }

    // Only Create and Edit — the list is the Questions tab on the service
    public static function getPages(): array
    {
        return [
            'create' => CreateServiceQuestion::route('/create'),  // /admin/services/1/service-questions/create
            'edit' => EditServiceQuestion::route('/{record}/edit'), // /admin/services/1/service-questions/5/edit
        ];
    }
}
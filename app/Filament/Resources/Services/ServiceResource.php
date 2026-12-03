<?php

namespace App\Filament\Resources\Services;                        // where this class lives

use App\Filament\Resources\Services\Pages\CreateService;          // "New service" page
use App\Filament\Resources\Services\Pages\EditService;            // "Edit service" page
use App\Filament\Resources\Services\Pages\ListServices;           // the services list
use App\Filament\Resources\Services\Pages\ViewService;            // the view page (where tabs show)
use App\Filament\Resources\Services\RelationManagers\ServiceActivitiesRelationManager; // Activities tab
use App\Filament\Resources\Services\RelationManagers\ServicePackagingRelationManager;  // NEW: Packaging tab
use App\Filament\Resources\Services\RelationManagers\ServiceQuestionsRelationManager;  // Questions tab
use App\Filament\Resources\Services\RelationManagers\ServiceTypesRelationManager;      // Types tab
use App\Filament\Resources\Services\Schemas\ServiceForm;          // the service form fields
use App\Filament\Resources\Services\Tables\ServicesTable;         // the services list columns
use App\Models\Service;                                           // the model this resource manages
use BackedEnum;                                                   // type used by the icon property
use Filament\Resources\Resource;                                  // base resource class
use Filament\Schemas\Schema;                                      // form container
use Filament\Support\Icons\Heroicon;                              // icon list
use Filament\Tables\Table;                                        // table container
use UnitEnum;                                                     // type used by the group property

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;             // manages the services table

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack; // sidebar icon (keep yours)

    protected static string|UnitEnum|null $navigationGroup = 'Master Data'; // sidebar group

    protected static ?int $navigationSort = 1;                    // position in the group (keep yours)

    protected static ?string $recordTitleAttribute = 'name';      // name shown in titles and search

    // Form comes from ServiceForm
    public static function form(Schema $schema): Schema
    {
        return ServiceForm::configure($schema);
    }

    // Table comes from ServicesTable
    public static function table(Table $table): Table
    {
        return ServicesTable::configure($table);
    }

    // Tabs under a service — order here = order on screen; each name must match its relationship
    public static function getRelations(): array
    {
        return [
            'serviceTypes' => ServiceTypesRelationManager::class,           // 1st tab: Types
            'serviceQuestions' => ServiceQuestionsRelationManager::class,   // 2nd tab: Questions
            'serviceActivities' => ServiceActivitiesRelationManager::class, // 3rd tab: Activities
            'packagingTypes' => ServicePackagingRelationManager::class,     // NEW 4th tab: Packaging (only when cargo details are on)
        ];
    }

    // The pages and their addresses
    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),                  // /admin/services
            'create' => CreateService::route('/create'),          // /admin/services/create
            'view' => ViewService::route('/{record}'),            // /admin/services/1
            'edit' => EditService::route('/{record}/edit'),       // /admin/services/1/edit
        ];
    }
}
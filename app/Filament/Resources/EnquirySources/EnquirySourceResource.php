<?php

namespace App\Filament\Resources\EnquirySources;

use App\Filament\Resources\EnquirySources\Pages\CreateEnquirySource;     // the "New enquiry source" page
use App\Filament\Resources\EnquirySources\Pages\EditEnquirySource;       // the "Edit enquiry source" page
use App\Filament\Resources\EnquirySources\Pages\ListEnquirySources;      // the list page
use App\Filament\Resources\EnquirySources\Schemas\EnquirySourceForm;     // the form layout
use App\Filament\Resources\EnquirySources\Tables\EnquirySourcesTable;    // the list layout
use App\Models\EnquirySource;                                            // the EnquirySource model
use BackedEnum;                                                          // type used for icons
use Filament\Resources\Resource;                                         // base class for Filament screens
use Filament\Schemas\Schema;                                             // form container
use Filament\Support\Icons\Heroicon;                                     // Filament's icon set
use Filament\Tables\Table;                                               // table container
use UnitEnum;                                                            // type used for menu group names

// Connects the EnquirySource model to the panel: menu entry, form, table and pages
class EnquirySourceResource extends Resource
{
    protected static ?string $model = EnquirySource::class;                                 // which model this screen manages
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;   // "incoming" icon in the menu
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';                // under "Master Data"
    protected static ?int $navigationSort = 2;                                              // after Services
    protected static ?string $modelLabel = 'enquiry source';                                // name of one record, e.g. "New enquiry source"
    protected static ?string $pluralModelLabel = 'enquiry sources';                         // name of the list, e.g. sidebar "Enquiry sources"
    protected static ?string $recordTitleAttribute = 'name';                                // titles use the name, e.g. "Edit Referral"

    // The form (see EnquirySourceForm.php)
    public static function form(Schema $schema): Schema
    {
        return EnquirySourceForm::configure($schema);
    }

    // The list (see EnquirySourcesTable.php)
    public static function table(Table $table): Table
    {
        return EnquirySourcesTable::configure($table);
    }

    // Related lists shown under a source (none)
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    // The three pages and their web addresses
    public static function getPages(): array
    {
        return [
            'index' => ListEnquirySources::route('/'),
            'create' => CreateEnquirySource::route('/create'),
            'edit' => EditEnquirySource::route('/{record}/edit'),
        ];
    }
}
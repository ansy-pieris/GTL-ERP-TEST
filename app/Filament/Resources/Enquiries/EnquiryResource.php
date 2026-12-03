<?php

namespace App\Filament\Resources\Enquiries;                       // where this class lives

use App\Filament\Resources\Enquiries\Pages\CreateEnquiry;         // "New enquiry" page
use App\Filament\Resources\Enquiries\Pages\EditEnquiry;           // "Edit enquiry" page
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;         // the enquiries list
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;           // NEW: the View page
use App\Filament\Resources\Enquiries\Schemas\EnquiryForm;         // the form
use App\Filament\Resources\Enquiries\Schemas\EnquiryInfolist;     // NEW: the View page layout
use App\Filament\Resources\Enquiries\Tables\EnquiriesTable;       // the list columns and filters
use App\Models\Enquiry;                                           // the model this resource manages
use BackedEnum;                                                   // type used by the icon property
use Filament\Resources\Resource;                                  // base resource class
use Filament\Schemas\Schema;                                      // form / layout container
use Filament\Support\Icons\Heroicon;                              // icon list
use Filament\Tables\Table;                                        // table container
use Illuminate\Database\Eloquent\Builder;                         // used to limit what each person sees
use UnitEnum;                                                     // type used by the group property

// Marketing → Enquiries
class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;             // manages the enquiries table

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;  // sidebar icon

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';  // sidebar group

    protected static ?int $navigationSort = 2;                    // after Customers

    protected static ?string $recordTitleAttribute = 'enquiry_no';  // ENQ-2026-0001 in titles

    // WHICH enquiries this person can see at all (applies to the list, tabs, counts and search)
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();                       // start with all enquiries
        $user = auth()->user();

        if ($user && ! $user->can('enquiries.view_all')) {         // not a manager / ops / finance…
            $query->where(fn (Builder $q) => $q
                ->where('responsible_id', $user->id)               // …only their own
                ->orWhereNull('responsible_id'));                  // …plus Unassigned ones
        }

        return $query;
    }

    // Form comes from EnquiryForm
    public static function form(Schema $schema): Schema
    {
        return EnquiryForm::configure($schema);
    }

    // NEW: the View page layout comes from EnquiryInfolist
    public static function infolist(Schema $schema): Schema
    {
        return EnquiryInfolist::configure($schema);
    }

    // Table comes from EnquiriesTable
    public static function table(Table $table): Table
    {
        return EnquiriesTable::configure($table);
    }

    // The pages and their addresses
    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),                 // /admin/enquiries
            'create' => CreateEnquiry::route('/create'),          // /admin/enquiries/create
            'view' => ViewEnquiry::route('/{record}'),            // NEW: /admin/enquiries/1
            'edit' => EditEnquiry::route('/{record}/edit'),       // /admin/enquiries/1/edit
        ];
    }
}
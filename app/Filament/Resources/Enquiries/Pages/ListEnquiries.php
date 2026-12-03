<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use Filament\Actions\CreateAction;                                // NEW: "New enquiry" button
use Filament\Resources\Pages\ListRecords;                         // ready-made list page
use Filament\Schemas\Components\Tabs\Tab;                         // one tab above the list
use Illuminate\Database\Eloquent\Builder;                         // used to filter each tab

// The enquiries list page
class ListEnquiries extends ListRecords
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    // NEW: button at the top of the page
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New enquiry'),           // only shown to users with enquiries.create
        ];
    }

    // The tabs above the list — counts only include what this person is allowed to see
    public function getTabs(): array
    {
        $visible = fn () => EnquiryResource::getEloquentQuery();  // the same "who can see what" filter as the list

        return [
            'mine' => Tab::make('My enquiries')                   // where I'm responsible
                ->badge(fn () => $visible()->where('responsible_id', auth()->id())->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('responsible_id', auth()->id())),
            'unassigned' => Tab::make('Unassigned')               // waiting for a manager
                ->badge(fn () => $visible()->whereNull('responsible_id')->count())
                ->badgeColor('danger')                            // red count, so it gets noticed
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('responsible_id')),
            'all' => Tab::make('All'),                            // everything I'm allowed to see
        ];
    }

    // Open on "My enquiries"
    public function getDefaultActiveTab(): string|int|null
    {
        return 'mine';
    }
}
<?php

namespace App\Filament\Resources\Enquiries\Pages;                 // where this page lives

use App\Filament\Resources\Enquiries\EnquiryResource;             // the resource this page belongs to
use Filament\Actions\CreateAction;                                // "New enquiry" button
use Filament\Resources\Pages\ListRecords;                         // ready-made list page
use Filament\Schemas\Components\Tabs\Tab;                         // one tab above the list
use Illuminate\Database\Eloquent\Builder;                         // used to filter each tab

// The enquiries list page
class ListEnquiries extends ListRecords
{
    protected static string $resource = EnquiryResource::class;   // belongs to the Enquiries screen

    // Button at the top of the page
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
                ->badge(fn () => $visible()->where('responsible_id', auth()->id())->count())          // how many are mine
                ->modifyQueryUsing(fn (Builder $query) => $query->where('responsible_id', auth()->id())),

            'unassigned' => Tab::make('Unassigned')               // waiting for a manager
                ->badge(fn () => $visible()->whereNull('responsible_id')->count())                    // how many are waiting
                ->badgeColor('danger')                            // red count, so it gets noticed
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('responsible_id')),

            'assigned' => Tab::make('Assigned')                   // NEW: someone is responsible (anyone)
                ->visible(fn () => auth()->user()->can('enquiries.view_all'))                         // NEW: managers only (staff would see the same as "My enquiries")
                ->badge(fn () => $visible()->whereNotNull('responsible_id')->count())                 // NEW: how many are being handled
                ->badgeColor('success')                           // NEW: green count
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('responsible_id')),   // NEW: only enquiries with a responsible person

            'all' => Tab::make('All'),                            // everything I'm allowed to see
        ];
    }

    // Open on "My enquiries"
    public function getDefaultActiveTab(): string|int|null
    {
        return 'mine';
    }
}
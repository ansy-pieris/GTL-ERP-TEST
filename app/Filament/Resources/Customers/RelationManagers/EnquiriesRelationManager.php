<?php

namespace App\Filament\Resources\Customers\RelationManagers;      // tabs under a customer live here

use App\Filament\Resources\Enquiries\EnquiryResource;             // to open an enquiry's View page
use App\Models\Enquiry;                                           // STATUSES list
use Filament\Resources\RelationManagers\RelationManager;          // base class for tabs under a record
use Filament\Tables\Columns\TextColumn;                           // text column
use Filament\Tables\Table;                                        // the table itself
use Illuminate\Database\Eloquent\Builder;                         // used to limit what each person sees
use Illuminate\Database\Eloquent\Model;                           // type hint for canViewForRecord

// The Enquiries tab on a customer — read-only; click a row to open the enquiry
class EnquiriesRelationManager extends RelationManager
{
    protected static string $relationship = 'enquiries';          // uses Customer::enquiries()

    protected static ?string $title = 'Enquiries';                // tab name shown on the page

    // Only show this tab to people who can see enquiries at all
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->can('viewAny', Enquiry::class);
    }

    // The list inside the tab
    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {        // the same "who sees what" rule as the Enquiries screen
                $user = auth()->user();
                $query->with(['contact', 'responsible']);         // load in one go (faster)
                if (! $user->can('enquiries.view_all')) {
                    $query->where(fn (Builder $q) => $q
                        ->where('responsible_id', $user->id)      // their own…
                        ->orWhereNull('responsible_id'));         // …plus Unassigned ones
                }
            })
            ->defaultSort('created_at', 'desc')                   // newest first
            ->columns([
                TextColumn::make('enquiry_no')
                    ->label('Enquiry')
                    ->searchable(),
                TextColumn::make('contact.name')
                    ->label('Contact')
                    ->placeholder('—'),
                TextColumn::make('responsible.name')
                    ->label('Responsible')
                    ->placeholder('Unassigned')
                    ->color(fn (Enquiry $record) => $record->responsible_id ? null : 'danger'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Enquiry::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'new'       => 'info',
                        'quoted'    => 'primary',
                        'follow_up' => 'warning',
                        'won'       => 'success',
                        'lost'      => 'danger',
                        default     => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime('d M Y, H:i'),
            ])
            ->recordUrl(fn (Enquiry $record) => EnquiryResource::getUrl('view', ['record' => $record]))   // click → open the enquiry
            ->emptyStateHeading('No enquiries yet')
            ->emptyStateDescription('Use "New enquiry" at the top of this page to add one.');
    }
}
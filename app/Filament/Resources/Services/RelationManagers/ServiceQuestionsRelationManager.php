<?php

namespace App\Filament\Resources\Services\RelationManagers;      // same folder as the Types and Activities tabs

use App\Filament\Resources\Services\Resources\ServiceQuestions\ServiceQuestionResource;  // the question's own pages
use App\Models\ServiceQuestion;                                   // for the KINDS list and type hints
use Filament\Actions\CreateAction;                                // "Add question" button (a link to the Add page)
use Filament\Actions\DeleteAction;                                // NEW: "Delete" button (Super Admin, via the policy)
use Filament\Actions\EditAction;                                  // "Edit" button (a link to the Edit page)
use Filament\Resources\RelationManagers\RelationManager;          // base class for tabs under a record
use Filament\Tables\Columns\IconColumn;                           // tick / cross column
use Filament\Tables\Columns\TextColumn;                           // text column
use Filament\Tables\Columns\ToggleColumn;                         // on/off switch inside the table
use Filament\Tables\Filters\TernaryFilter;                        // 3-choice filter (active / switched off / all)
use Filament\Tables\Table;                                        // the table itself
use Illuminate\Database\Eloquent\Builder;                         // used to load data
use Illuminate\Support\Facades\DB;                                // NEW: all-or-nothing database work

// The Questions tab on a service — the list; adding and editing happen on the question's own page
class ServiceQuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'serviceQuestions';   // uses Service::serviceQuestions()

    protected static ?string $relatedResource = ServiceQuestionResource::class;  // Add / Edit open the question page

    protected static ?string $title = 'Enquiry Questions';                // tab name shown on the page

    // Allow Add / Edit / reorder / toggle on the View page too
    public function isReadOnly(): bool
    {
        return false;
    }

    // The list inside the tab
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')                        // name used in titles
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('serviceTypes')                             // load stickers in one go (faster)
                ->withCount('options'))                            // count options in one go (faster)
            ->defaultSort('sort_order')                            // show in the order staff set
            ->reorderable('sort_order')                            // drag-and-drop reordering
            ->columns([
                TextColumn::make('label')
                    ->label('Question')
                    ->description(fn (ServiceQuestion $record) => $record->section)  // section in small text underneath
                    ->searchable(),                                // search box above the table
                TextColumn::make('kind')
                    ->label('Kind')
                    ->badge()                                      // coloured pill
                    ->formatStateUsing(fn (string $state) => ServiceQuestion::KINDS[$state] ?? $state), // friendly name
                TextColumn::make('serviceTypes.name')
                    ->label('Shows for')
                    ->badge()                                      // one chip per sticker
                    ->color('warning')                             // sticker colour
                    ->placeholder('All types'),                    // shown when there are no stickers
                TextColumn::make('options_count')
                    ->label('Options')
                    ->badge()                                      // small pill
                    ->color(fn ($state, ServiceQuestion $record) => $record->hasOptions() && $state == 0 ? 'danger' : 'gray') // red if options are missing
                    ->formatStateUsing(fn ($state, ServiceQuestion $record) => ! $record->hasOptions()
                        ? '—'                                      // Number / Text don't use options
                        : ($state == 0 ? 'None yet' : $state)),    // warn when a Dropdown / Checklist has none
                IconColumn::make('is_required')
                    ->label('Required')
                    ->boolean(),                                   // tick or cross
                ToggleColumn::make('is_active')
                    ->label('Active')                              // switch on/off right in the list
                    ->disabled(fn () => ! auth()->user()->can('services.manage')),  // view-only users can't flip it
            ])
            ->filters([
                TernaryFilter::make('is_active')                   // filter on the Active switch
                    ->label('Status')
                    ->trueLabel('Active only')                     // default view
                    ->falseLabel('Switched off only')              // to find retired questions
                    ->placeholder('All questions')                 // everything
                    ->default(true),                               // start on "Active only" (switched-off ones hidden)
            ])
            ->headerActions([
                CreateAction::make()->label('Add question'),       // goes to the Add question page
            ])
            ->recordActions([
                EditAction::make(),                                // goes to the Edit question page
                DeleteAction::make()                               // NEW: only shown if the policy allows (Super Admin, never used)
                    ->modalDescription('This permanently deletes the question and its options. Use it only for test data or mistakes.')
                    ->using(fn (ServiceQuestion $record): bool => DB::transaction(function () use ($record) {   // all or nothing
                        $record->options->each->delete();          // options first (the database blocks deleting a question that has options)
                        return $record->delete();                  // then the question (its stickers go automatically)
                    })),
            ])
            ->emptyStateHeading('No questions yet')                // shown when the list is empty
            ->emptyStateDescription('Add the questions customers should answer for this service.');
    }
}
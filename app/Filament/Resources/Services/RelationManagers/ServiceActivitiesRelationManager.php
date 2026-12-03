<?php

namespace App\Filament\Resources\Services\RelationManagers;      // same folder as the Types and Questions tabs

use Filament\Actions\CreateAction;                    // "New activity" button
use Filament\Actions\DeleteAction;                    // NEW: "Delete" button (Super Admin, via the policy)
use Filament\Actions\EditAction;                      // "Edit" button on each row
use Filament\Forms\Components\TextInput;              // text box field
use Filament\Forms\Components\Toggle;                 // on/off switch
use Filament\Resources\RelationManagers\RelationManager;   // base class for lists inside a record's page
use Filament\Schemas\Schema;                          // form container
use Filament\Tables\Columns\TextColumn;               // text column
use Filament\Tables\Columns\ToggleColumn;             // on/off switch inside the list
use Filament\Tables\Filters\TernaryFilter;            // all / yes / no filter
use Filament\Tables\Table;                            // table container
use Illuminate\Validation\Rules\Unique;               // lets us narrow the duplicate check to this service

// The "Activities" list shown inside each service's page (Edit and View)
class ServiceActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'serviceActivities';     // the link defined in Service.php
    protected static ?string $title = 'Service Activities';                  // heading of the list
    protected static ?string $modelLabel = 'service activity';               // e.g. "New activity"

    // Allow changes on the View page too (the policy still decides who can actually change things)
    public function isReadOnly(): bool
    {
        return false;
    }

    // The form for adding / editing one activity
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Name: required; unique WITHIN this service, with a friendly message
                TextInput::make('name')->required()->maxLength(100)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('service_id', $this->getOwnerRecord()->id))
                    ->validationMessages(['unique' => 'This activity already exists for this service.']),

                // Active: on by default; switched off = hidden from enquiry forms
                Toggle::make('is_active')->label('Active')->default(true),
            ]);
    }

    // The list of this service's activities
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')                // name used in pop-up titles
            ->columns([
                TextColumn::make('name')->searchable(),   // activity name, with a search box
                ToggleColumn::make('is_active')->label('Active')
                    ->disabled(fn () => ! auth()->user()->can('activities.manage')),   // locked without activities.manage
            ])
            ->reorderable('sort_order')                   // drag to reorder (hidden without activities.manage, via the policy)
            ->defaultSort('sort_order')                   // always show in display order
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),   // all / active / switched off
            ])
            ->headerActions([
                CreateAction::make(),                     // "New activity" (hidden without activities.manage)
            ])
            ->recordActions([
                EditAction::make(),                       // "Edit" (hidden without activities.manage)
                DeleteAction::make()                      // NEW: only shown if the policy allows (Super Admin, never used)
                    ->modalDescription('Use this only for test data or mistakes. To retire an activity, switch it off instead.'),
            ])
            ->toolbarActions([]);                          // no bulk delete
    }
}
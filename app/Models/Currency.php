<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// A currency customers can be billed in (LKR, USD, EUR, GBP…) — one shared list for the whole system
#[Fillable(['code', 'name', 'symbol', 'is_active', 'sort_order'])]
class Currency extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',                    // stored 1/0 → true/false
            'sort_order' => 'integer',                    // position as a whole number
        ];
    }

    // Shortcut: Currency::active() = only switched-on currencies, in display order (used by dropdowns)
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Just before a NEW currency is saved: if no position was given, put it at the end of the list
    protected static function booted(): void
    {
        static::creating(function (Currency $currency) {
            if (blank($currency->sort_order)) {           // only when no position was given (the seeder gives one)
                $currency->sort_order = (static::max('sort_order') ?? 0) + 1;
            }
        });
    }

    // Activity log settings: record only these fields, only when they actually change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'symbol', 'is_active', 'sort_order'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('master-data');
    }
}
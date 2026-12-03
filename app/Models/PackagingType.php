<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// One packaging choice in a service's cargo details (e.g. CFS → "CTN", "Pallet", "Others")
#[Fillable(['service_id', 'name', 'asks_specify', 'is_active', 'sort_order'])]
class PackagingType extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'asks_specify' => 'boolean',                  // stored 1/0 → true/false
            'is_active'    => 'boolean',                  // stored 1/0 → true/false
            'sort_order'   => 'integer',                  // position as a whole number
        ];
    }

    // This packaging belongs to one service ($packaging->service->name = "CFS")
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // Shortcut: PackagingType::active() = only switched-on items, in display order (used by the customer form)
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Just before a NEW item is saved: if no position was given, put it at the end of ITS OWN service's list
    protected static function booted(): void
    {
        static::creating(function (PackagingType $packaging) {
            if (blank($packaging->sort_order)) {          // only when no position was given
                $packaging->sort_order = (static::where('service_id', $packaging->service_id)->max('sort_order') ?? 0) + 1;
            }
        });
    }

    // Activity log settings: record only these fields, only when they actually change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['service_id', 'name', 'asks_specify', 'is_active', 'sort_order'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('master-data');
    }
}
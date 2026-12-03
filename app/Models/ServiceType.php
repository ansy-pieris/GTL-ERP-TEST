<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// A type of a service (e.g. Warehouse rent → Ambient, Cool room, Office, Yard) — decides which questions the customer sees
#[Fillable(['service_id', 'name', 'is_active', 'sort_order'])]
class ServiceType extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',                     // stored 1/0 → true/false
            'sort_order' => 'integer',                    // position as a whole number
        ];
    }

    // This type belongs to one service ($type->service->name = "Warehouse rent")
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // Shortcut: ServiceType::active() = only switched-on types, in display order (used by the customer form)
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Just before a NEW type is saved: put it at the end of ITS OWN service's list
    protected static function booted(): void
    {
        static::creating(function (ServiceType $type) {
            $type->sort_order = (static::where('service_id', $type->service_id)->max('sort_order') ?? 0) + 1;
        });
    }

    // Activity log settings: record only these fields, only when they actually change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['service_id', 'name', 'is_active', 'sort_order'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('master-data');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// A work task inside a service (e.g. Warehouse → Pick and pack) — ticked on enquiries
#[Fillable(['service_id', 'name', 'is_active', 'sort_order'])]
class ServiceActivity extends Model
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

    // This activity belongs to one service (the link is the service_id column)
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // Shortcut: ServiceActivity::active() = only switched-on activities, in display order (used by enquiry forms)
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Just before a NEW activity is saved: put it at the end of ITS OWN service's list
    protected static function booted(): void
    {
        static::creating(function (ServiceActivity $activity) {
            $activity->sort_order = (static::where('service_id', $activity->service_id)->max('sort_order') ?? 0) + 1;
        });
    }

    // Activity log settings: record only these fields, only when they change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['service_id', 'name', 'is_active', 'sort_order'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('master-data');
    }
}
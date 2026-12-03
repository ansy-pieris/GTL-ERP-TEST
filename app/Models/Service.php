<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\HasMany;       // "has many" link type (types, questions, activities, packaging)
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// A service GTL offers (Warehouse, CFS, MCC, Transport, VAS) — used in dropdowns across the system
#[Fillable([
    'code', 'name', 'is_active', 'sort_order',
    'asks_cargo_details', 'asks_period', 'period_label', 'period_units', 'allows_ongoing', 'allows_one_off', // enquiry form settings
])]
class Service extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // The period units a service can offer: saved value => name shown on screen
    public const PERIOD_UNITS = [
        'days'   => 'Days',
        'weeks'  => 'Weeks',
        'months' => 'Months',
        'years'  => 'Years',
    ];

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'is_active'          => 'boolean',            // stored 1/0 → true/false
            'sort_order'         => 'integer',            // position as a whole number
            'asks_cargo_details' => 'boolean',            // stored 1/0 → true/false
            'asks_period'        => 'boolean',            // stored 1/0 → true/false
            'period_units'       => 'array',              // stored text ["months","years"] ↔ a real list
            'allows_ongoing'     => 'boolean',            // stored 1/0 → true/false
            'allows_one_off'     => 'boolean',            // stored 1/0 → true/false
        ];
    }

    // A service has many types (e.g. Warehouse rent → Ambient, Cool room, Office, Yard), in display order
    public function serviceTypes(): HasMany
    {
        return $this->hasMany(ServiceType::class)->orderBy('sort_order');
    }

    // A service has many questions for its enquiry form (e.g. Warehouse rent → Floor load), in display order
    public function serviceQuestions(): HasMany
    {
        return $this->hasMany(ServiceQuestion::class)->orderBy('sort_order');
    }

    // A service has many work activities, in display order (named serviceActivities to avoid confusion with the activity LOG)
    public function serviceActivities(): HasMany
    {
        return $this->hasMany(ServiceActivity::class)->orderBy('sort_order');
    }

    // NEW: a service has many packaging choices for its cargo details (e.g. CFS → CTN, Pallet), in display order
    public function packagingTypes(): HasMany
    {
        return $this->hasMany(PackagingType::class)->orderBy('sort_order');
    }

    // Shortcut: Service::active() = only switched-on services, in display order (used by every dropdown)
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Just before a NEW service is saved: put it at the end of the list
    protected static function booted(): void
    {
        static::creating(function (Service $service) {
            $service->sort_order = (static::max('sort_order') ?? 0) + 1;
        });
    }

    // Activity log settings: record only these fields, only when they actually change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'code', 'name', 'is_active', 'sort_order',
                'asks_cargo_details', 'asks_period', 'period_label', 'period_units', 'allows_ongoing', 'allows_one_off',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('master-data');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns that may be saved
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Illuminate\Database\Eloquent\Relations\HasMany;       // "has many" link type

// One service block in an enquiry (e.g. "Warehouse rent → Ambient, from 1 Jan, 12 months")
#[Fillable([
    'enquiry_id', 'service_id', 'service_name', 'service_type_id', 'service_type_name',
    'required_from', 'period_kind', 'period_value', 'period_unit', 'sort_order',
])]
class EnquiryService extends Model
{
    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'required_from' => 'date',                    // a real date
            'period_value'  => 'integer',                 // whole number
            'sort_order'    => 'integer',
        ];
    }

    // The enquiry this block belongs to
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    // The original service (may be empty if it was ever removed — service_name keeps the copy)
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // The original type (if any — service_type_name keeps the copy)
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    // The answered questions, in question order
    public function answers(): HasMany
    {
        return $this->hasMany(EnquiryAnswer::class)->orderBy('sort_order');
    }

    // The cargo lines, in order
    public function cargoRows(): HasMany
    {
        return $this->hasMany(EnquiryCargoRow::class)->orderBy('sort_order');
    }

    // The ticked activities and VAS extras
    public function activities(): HasMany
    {
        return $this->hasMany(EnquiryActivity::class);
    }

    // Readable period: "12 Months", "Ongoing", "One-off" (or null if not asked)
    public function periodLabel(): ?string
    {
        return match ($this->period_kind) {
            'fixed'   => $this->period_value . ' ' . (Service::PERIOD_UNITS[$this->period_unit] ?? $this->period_unit),
            'ongoing' => 'Ongoing',
            'one_off' => 'One-off',
            default   => null,
        };
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns that may be saved
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type

// One cargo line in a block (packaging + sizes in cm / kg / CBM; empty = N/A)
#[Fillable([
    'enquiry_service_id', 'packaging_type_id', 'packaging_name', 'packaging_specify',
    'length_cm', 'width_cm', 'height_cm', 'weight_kg', 'volume_cbm', 'quantity', 'sort_order',
])]
class EnquiryCargoRow extends Model
{
    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'length_cm'  => 'decimal:2',                  // e.g. 40.50
            'width_cm'   => 'decimal:2',
            'height_cm'  => 'decimal:2',
            'weight_kg'  => 'decimal:2',
            'volume_cbm' => 'decimal:3',                  // e.g. 0.035
            'quantity'   => 'integer',
            'sort_order' => 'integer',
        ];
    }

    // The block this cargo line belongs to
    public function block(): BelongsTo
    {
        return $this->belongsTo(EnquiryService::class, 'enquiry_service_id');
    }

    // The original packaging (may be empty if it was ever removed — packaging_name keeps the copy)
    public function packagingType(): BelongsTo
    {
        return $this->belongsTo(PackagingType::class);
    }
}
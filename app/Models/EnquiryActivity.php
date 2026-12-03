<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns that may be saved
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type

// One ticked activity in a block (is_additional = yes → an extra VAS item)
#[Fillable(['enquiry_service_id', 'service_activity_id', 'activity_name', 'is_additional'])]
class EnquiryActivity extends Model
{
    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'is_additional' => 'boolean',                 // stored 1/0 → true/false
        ];
    }

    // The block this activity belongs to
    public function block(): BelongsTo
    {
        return $this->belongsTo(EnquiryService::class, 'enquiry_service_id');
    }

    // The original activity (may be empty if it was ever removed — activity_name keeps the copy)
    public function serviceActivity(): BelongsTo
    {
        return $this->belongsTo(ServiceActivity::class);
    }
}
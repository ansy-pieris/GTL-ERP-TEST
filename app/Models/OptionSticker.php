<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;         // base class for link (sticker) table models

// One option sticker ("this option shows for this type") — exists so sticker changes reach the activity log
class OptionSticker extends Pivot
{
    protected $table = 'question_option_service_type';    // the option sticker table

    public $timestamps = false;                           // this table has no created_at / updated_at

    // Listen for stickers being added or removed
    protected static function booted(): void
    {
        static::created(fn (OptionSticker $sticker) => $sticker->logChange('added'));    // a type was ticked
        static::deleted(fn (OptionSticker $sticker) => $sticker->logChange('removed'));  // a type was unticked
    }

    // Write one line to the activity log, e.g. "Shows for: added Office", against the option
    protected function logChange(string $change): void
    {
        $option = QuestionOption::find($this->question_option_id);       // which option
        $type = ServiceType::find($this->service_type_id);               // which type
        if (! $option || ! $type) return;                                // safety: skip if either is missing

        activity('master-data')                           // same log group as other master data
            ->performedOn($option)                        // the log line belongs to this option
            ->event('updated')                            // counts as an update to the option
            ->log("Shows for: {$change} {$type->name}");  // the text shown in the log
    }
}
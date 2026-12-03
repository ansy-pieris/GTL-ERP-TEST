<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;         // base class for link (sticker) table models

// One question sticker ("this question shows for this type") — exists so sticker changes reach the activity log
class QuestionSticker extends Pivot
{
    protected $table = 'service_question_service_type';   // the question sticker table

    public $timestamps = false;                           // this table has no created_at / updated_at

    // Listen for stickers being added or removed
    protected static function booted(): void
    {
        static::created(fn (QuestionSticker $sticker) => $sticker->logChange('added'));    // a type was ticked
        static::deleted(fn (QuestionSticker $sticker) => $sticker->logChange('removed'));  // a type was unticked
    }

    // Write one line to the activity log, e.g. "Shows for: added Cool room", against the question
    protected function logChange(string $change): void
    {
        $question = ServiceQuestion::find($this->service_question_id);   // which question
        $type = ServiceType::find($this->service_type_id);               // which type
        if (! $question || ! $type) return;                              // safety: skip if either is missing

        activity('master-data')                           // same log group as other master data
            ->performedOn($question)                      // the log line belongs to this question
            ->event('updated')                            // counts as an update to the question
            ->log("Shows for: {$change} {$type->name}");  // the text shown in the log
    }
}
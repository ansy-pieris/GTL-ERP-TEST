<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Illuminate\Database\Eloquent\Relations\BelongsToMany; // "many to many" link type (used for stickers)
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// One choice inside a Dropdown or Checklist question (e.g. Utilities → "Power", or "Others" with a Please specify box)
#[Fillable(['service_question_id', 'label', 'asks_specify', 'is_active', 'sort_order'])]  // CHANGED: added asks_specify
class QuestionOption extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'asks_specify' => 'boolean',                  // NEW: stored 1/0 → true/false
            'is_active'    => 'boolean',                  // stored 1/0 → true/false
            'sort_order'   => 'integer',                  // position as a whole number
        ];
    }

    // This option belongs to one question ($option->question->label = "Utilities")
    public function question(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestion::class, 'service_question_id'); // column named because the method isn't "serviceQuestion"
    }

    // STICKERS: the types this option shows for (none = shows for all types)
    public function serviceTypes(): BelongsToMany
    {
        return $this->belongsToMany(ServiceType::class, 'question_option_service_type')
            ->using(OptionSticker::class);                // go through OptionSticker so sticker changes are logged
    }

    // Shortcut: QuestionOption::active() = only switched-on options, in display order
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Just before a NEW option is saved: if no position was given, put it at the end of its question's list
    protected static function booted(): void
    {
        static::creating(function (QuestionOption $option) {
            if (blank($option->sort_order)) {             // only when no position was given
                $option->sort_order = (static::where('service_question_id', $option->service_question_id)->max('sort_order') ?? 0) + 1;
            }
        });
    }

    // Activity log settings: record only these fields, only when they actually change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['service_question_id', 'label', 'asks_specify', 'is_active', 'sort_order'])  // CHANGED: added asks_specify
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('master-data');
    }
}
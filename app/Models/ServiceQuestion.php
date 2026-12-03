<?php

namespace App\Models;                                     // where this class lives

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Illuminate\Database\Eloquent\Relations\BelongsToMany; // "many to many" link type (used for stickers)
use Illuminate\Database\Eloquent\Relations\HasMany;       // "has many" link type
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// A question on the enquiry form for one service (e.g. Warehouse rent → "Floor load")
#[Fillable(['service_id', 'label', 'help_text', 'kind', 'section', 'unit', 'allow_na', 'is_required', 'is_active', 'sort_order'])]
class ServiceQuestion extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // The 4 kinds of question: saved value => name staff see in the Kind dropdown
    public const KINDS = [
        'dropdown'  => 'Dropdown (pick one)',
        'checklist' => 'Checklist (tick many)',
        'number'    => 'Number',
        'text'      => 'Text',
    ];

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'allow_na'    => 'boolean',                   // stored 1/0 → true/false
            'is_required' => 'boolean',                   // stored 1/0 → true/false
            'is_active'   => 'boolean',                   // stored 1/0 → true/false
            'sort_order'  => 'integer',                   // position as a whole number
        ];
    }

    // This question belongs to one service ($question->service->name = "Warehouse rent")
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // This question has many options (only used by Dropdown and Checklist), in display order
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    // STICKERS: the types this question shows for (none = shows for all types)
    public function serviceTypes(): BelongsToMany
    {
        return $this->belongsToMany(ServiceType::class, 'service_question_service_type')
            ->using(QuestionSticker::class);              // go through QuestionSticker so changes are logged
    }

    // Helper: true if this kind needs options (Dropdown or Checklist)
    public function hasOptions(): bool
    {
        return in_array($this->kind, ['dropdown', 'checklist']);
    }

    // Shortcut: ServiceQuestion::active() = only switched-on questions, in display order
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Automatic rules that run when a question is saved
    protected static function booted(): void
    {
        // Just before a NEW question is saved: put it at the end of ITS OWN service's list
        static::creating(function (ServiceQuestion $question) {
            $question->sort_order = (static::where('service_id', $question->service_id)->max('sort_order') ?? 0) + 1;
        });

        // NEW: before EVERY save — tidy the section name so one section is always spelled one way
        static::saving(function (ServiceQuestion $question) {
            $section = trim(preg_replace('/\s+/', ' ', (string) $question->section));   // remove extra spaces (start, end, double)

            if ($section === '') {                        // nothing typed
                $question->section = null;                // = no section
                return;
            }

            $existing = static::where('service_id', $question->service_id)      // same service only
                ->whereRaw('LOWER(TRIM(section)) = ?', [mb_strtolower($section)])   // same name, ignoring capitals and spaces
                ->when($question->exists, fn (Builder $q) => $q->whereKeyNot($question->getKey()))   // not this question itself
                ->value('section');                       // the spelling already in use (or null)

            $question->section = $existing !== null ? trim($existing) : $section;   // copy that spelling, or keep the new one
        });
    }

    // Activity log settings: record only these fields, only when they actually change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['service_id', 'label', 'help_text', 'kind', 'section', 'unit', 'allow_na', 'is_required', 'is_active', 'sort_order'])
            ->logOnlyDirty()                              // only fields that changed
            ->dontLogEmptyChanges()                       // skip saves that changed nothing
            ->useLogName('master-data');                  // grouped under "master-data"
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Builder;                 // used by the "active" shortcut
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// How an enquiry reached GTL (Email, Phone, Referral…) — used in the enquiry form's dropdown
#[Fillable(['name', 'details_mode', 'is_active', 'sort_order'])]
class EnquirySource extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // "Ask for details" choices: stored word => label shown on screen (used by the form, the list and later the enquiry form)
    public const DETAILS_MODES = [
        'none' => "Don't ask",
        'optional' => 'Ask (optional)',
        'required' => 'Ask (required)',
    ];

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',                     // stored 1/0 → true/false
            'sort_order' => 'integer',                    // position as a whole number
        ];
    }

    // Shortcut: EnquirySource::active() = only switched-on sources, in display order (used by the enquiry form)
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    // Just before a NEW source is saved: put it at the end of the list
    protected static function booted(): void
    {
        static::creating(function (EnquirySource $source) {
            $source->sort_order = (static::max('sort_order') ?? 0) + 1;
        });
    }

    // Activity log settings: record only these fields, only when they change, under the "master-data" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'details_mode', 'is_active', 'sort_order'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('master-data');
    }
}
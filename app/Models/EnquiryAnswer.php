<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns that may be saved
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Illuminate\Database\Eloquent\Relations\HasMany;       // "has many" link type

// One answered question in a block (with a COPY of the question's wording)
#[Fillable([
    'enquiry_service_id', 'service_question_id', 'question_label', 'kind', 'unit', 'section',
    'value_number', 'value_text', 'is_na', 'sort_order',
])]
class EnquiryAnswer extends Model
{
    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'value_number' => 'decimal:3',                // number with up to 3 decimals
            'is_na'        => 'boolean',                  // stored 1/0 → true/false
            'sort_order'   => 'integer',
        ];
    }

    // The block this answer belongs to
    public function block(): BelongsTo
    {
        return $this->belongsTo(EnquiryService::class, 'enquiry_service_id');
    }

    // The original question (may be empty if it was ever removed — question_label keeps the copy)
    public function question(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestion::class, 'service_question_id');
    }

    // The picked / ticked options (Dropdown / Checklist)
    public function options(): HasMany
    {
        return $this->hasMany(EnquiryAnswerOption::class);
    }

    // Readable answer: "2000 kg per sq ft", "N/A", "Power, Others (solar backup)", or the typed text
    public function displayValue(): ?string
    {
        if ($this->is_na) return 'N/A';
        return match ($this->kind) {
            'number' => $this->value_number === null ? null
                : rtrim(rtrim((string) $this->value_number, '0'), '.') . ($this->unit ? " {$this->unit}" : ''),
            'text'   => $this->value_text,
            default  => $this->options->map(fn (EnquiryAnswerOption $o) =>
                $o->option_label . ($o->specify_text ? " ({$o->specify_text})" : ''))->join(', ') ?: null,
        };
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns that may be saved
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type

// One picked / ticked option of an answer (with a COPY of the option's wording)
#[Fillable(['enquiry_answer_id', 'question_option_id', 'option_label', 'specify_text'])]
class EnquiryAnswerOption extends Model
{
    // The answer this option belongs to
    public function answer(): BelongsTo
    {
        return $this->belongsTo(EnquiryAnswer::class, 'enquiry_answer_id');
    }

    // The original option (may be empty if it was ever removed — option_label keeps the copy)
    public function option(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }
}
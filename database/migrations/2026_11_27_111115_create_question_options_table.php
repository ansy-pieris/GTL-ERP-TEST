<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the options table and the option stickers table
    public function up(): void
    {
        // OPTIONS: one row = one choice inside a dropdown or checklist question
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->foreignId('service_question_id')              // which question this option belongs to
                  ->constrained()                                 // must be a real question
                  ->restrictOnDelete();                           // a question with options can't be deleted
            $table->string('label');                              // the choice, e.g. "Power"
            $table->boolean('is_active')->default(true);          // switched off = hidden from new enquiries
            $table->unsignedInteger('sort_order')->default(0);    // position inside the question
            $table->timestamps();                                 // created_at and updated_at
            $table->unique(['service_question_id', 'label']);     // no duplicate options inside one question
        });

        // OPTION STICKERS: one row = "this option shows for this type" (no rows = shows for all types)
        Schema::create('question_option_service_type', function (Blueprint $table) {
            $table->foreignId('question_option_id')               // which option
                  ->constrained()                                 // must be a real option
                  ->cascadeOnDelete();                            // option removed = its stickers removed too
            $table->foreignId('service_type_id')                  // which type (Ambient, Office…)
                  ->constrained()                                 // must be a real type
                  ->cascadeOnDelete();                            // type removed = its stickers removed too
            $table->primary(['question_option_id', 'service_type_id']); // same sticker can't be added twice
        });
    }

    // Runs on rollback: removes the stickers first (they depend on options), then the options
    public function down(): void
    {
        Schema::dropIfExists('question_option_service_type');
        Schema::dropIfExists('question_options');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the question cards table and the question stickers table
    public function up(): void
    {
        // QUESTION CARDS: one row = one question in one service
        Schema::create('service_questions', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->foreignId('service_id')                       // which service this question belongs to
                  ->constrained()                                 // must be a real row in "services"
                  ->restrictOnDelete();                           // a service with questions can't be deleted
            $table->string('label');                              // the question, e.g. "Floor load"
            $table->string('help_text')->nullable();              // small grey hint under the box (optional)
            $table->string('kind', 20);                           // dropdown / checklist / number / text
            $table->string('section', 100)->nullable();           // heading it's grouped under (optional)
            $table->string('unit', 30)->nullable();               // for numbers: sq ft, kg, °C… (optional)
            $table->boolean('allow_na')->default(false);          // for numbers: show an N/A tick
            $table->boolean('is_required')->default(false);       // customer must answer it
            $table->boolean('is_active')->default(true);          // switched off = hidden from new enquiries
            $table->unsignedInteger('sort_order')->default(0);    // position in the list (drag to reorder)
            $table->timestamps();                                 // created_at and updated_at
            $table->unique(['service_id', 'label']);              // no duplicate question names inside one service
        });

        // QUESTION STICKERS: one row = "this question shows for this type" (no rows = shows for all types)
        Schema::create('service_question_service_type', function (Blueprint $table) {
            $table->foreignId('service_question_id')              // which question
                  ->constrained()                                 // must be a real question
                  ->cascadeOnDelete();                            // question removed = its stickers removed too
            $table->foreignId('service_type_id')                  // which type (Ambient, Cool room…)
                  ->constrained()                                 // must be a real type
                  ->cascadeOnDelete();                            // type removed = its stickers removed too
            $table->primary(['service_question_id', 'service_type_id']); // same sticker can't be added twice
        });
    }

    // Runs on rollback: removes the stickers first (they depend on questions), then the questions
    public function down(): void
    {
        Schema::dropIfExists('service_question_service_type');
        Schema::dropIfExists('service_questions');
    }
};
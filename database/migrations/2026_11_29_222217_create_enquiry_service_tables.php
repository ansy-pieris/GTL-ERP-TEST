<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": the 5 tables that hold an enquiry's service blocks
    public function up(): void
    {
        // 1. BLOCKS — one row per service block in an enquiry
        Schema::create('enquiry_services', function (Blueprint $table) {
            $table->id();                                                     // auto number
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete(); // which enquiry (deleted with it)
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();  // the original service
            $table->string('service_name', 100);                              // COPY of the service name
            $table->foreignId('service_type_id')->nullable()->constrained()->nullOnDelete(); // the original type (if any)
            $table->string('service_type_name', 100)->nullable();             // COPY of the type name
            $table->date('required_from')->nullable();                        // start date
            $table->string('period_kind', 20)->nullable();                    // fixed / ongoing / one_off
            $table->unsignedInteger('period_value')->nullable();              // e.g. 12 (only for "fixed")
            $table->string('period_unit', 20)->nullable();                    // days / weeks / months / years
            $table->unsignedInteger('sort_order')->default(0);                // block 1, block 2…
            $table->timestamps();
        });

        // 2. ANSWERS — one row per answered question in a block
        Schema::create('enquiry_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_service_id')->constrained()->cascadeOnDelete();     // which block (deleted with it)
            $table->foreignId('service_question_id')->nullable()->constrained()->nullOnDelete(); // the original question
            $table->string('question_label');                                 // COPY of the question text
            $table->string('kind', 20);                                       // COPY: dropdown / checklist / number / text
            $table->string('unit', 30)->nullable();                           // COPY of the unit (numbers)
            $table->string('section', 100)->nullable();                       // COPY of the section heading
            $table->decimal('value_number', 14, 3)->nullable();               // the answer, for Number
            $table->text('value_text')->nullable();                           // the answer, for Text
            $table->boolean('is_na')->default(false);                         // N/A ticked (Number)
            $table->unsignedInteger('sort_order')->default(0);                // same order as the questions
            $table->timestamps();
        });

        // 3. ANSWER OPTIONS — the picked (Dropdown) or ticked (Checklist) options of an answer
        Schema::create('enquiry_answer_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_answer_id')->constrained()->cascadeOnDelete();      // which answer (deleted with it)
            $table->foreignId('question_option_id')->nullable()->constrained()->nullOnDelete(); // the original option
            $table->string('option_label');                                   // COPY of the option text
            $table->string('specify_text')->nullable();                       // what they typed in "Please specify"
            $table->timestamps();
        });

        // 4. CARGO ROWS — one row per cargo line in a block (empty size = N/A)
        Schema::create('enquiry_cargo_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_service_id')->constrained()->cascadeOnDelete();     // which block (deleted with it)
            $table->foreignId('packaging_type_id')->nullable()->constrained()->nullOnDelete(); // the original packaging
            $table->string('packaging_name', 100);                            // COPY of the packaging name
            $table->string('packaging_specify')->nullable();                  // "Please specify" (e.g. for Others)
            $table->decimal('length_cm', 10, 2)->nullable();                  // empty = N/A
            $table->decimal('width_cm', 10, 2)->nullable();                   // empty = N/A
            $table->decimal('height_cm', 10, 2)->nullable();                  // empty = N/A
            $table->decimal('weight_kg', 12, 2)->nullable();                  // empty = N/A
            $table->decimal('volume_cbm', 12, 3)->nullable();                 // empty = N/A (3 decimals for small volumes)
            $table->unsignedInteger('quantity')->nullable();                  // empty = N/A
            $table->unsignedInteger('sort_order')->default(0);                // row 1, row 2…
            $table->timestamps();
        });

        // 5. ACTIVITIES — the ticked activities and VAS extras of a block
        Schema::create('enquiry_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_service_id')->constrained()->cascadeOnDelete();     // which block (deleted with it)
            $table->foreignId('service_activity_id')->nullable()->constrained()->nullOnDelete(); // the original activity
            $table->string('activity_name');                                  // COPY of the activity name
            $table->boolean('is_additional')->default(false);                 // no = the service's own; yes = extra VAS
            $table->timestamps();
        });
    }

    // Runs on rollback: removes the 5 tables (children first)
    public function down(): void
    {
        Schema::dropIfExists('enquiry_activities');
        Schema::dropIfExists('enquiry_cargo_rows');
        Schema::dropIfExists('enquiry_answer_options');
        Schema::dropIfExists('enquiry_answers');
        Schema::dropIfExists('enquiry_services');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the counters used for CUS-0001, ENQ-2026-0001, QUO-2026-0001…
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->string('type', 30);                           // what it counts: customer / enquiry / quotation
            $table->unsignedSmallInteger('year')->default(0);     // the year it counts for (0 = never resets)
            $table->unsignedInteger('last_number')->default(0);   // the last number handed out (starts at 0)
            $table->timestamps();                                 // created_at and updated_at
            $table->unique(['type', 'year']);                     // only ONE counter per type per year
        });
    }

    // Runs on rollback: removes the table
    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
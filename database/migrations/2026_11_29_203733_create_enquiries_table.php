<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the enquiries table (one row per request)
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->string('enquiry_no', 20)->unique();           // ENQ-2026-0001 — given by the system, never repeats
            $table->foreignId('customer_id')                      // which company
                  ->constrained()                                 // must be a real customer
                  ->restrictOnDelete();                           // a customer with enquiries can't be deleted directly
            $table->foreignId('contact_id')                       // which person sent it
                  ->nullable()
                  ->constrained()                                 // must be a real contact
                  ->restrictOnDelete();
            $table->string('channel', 20);                        // online / walk_in / phone / email / whatsapp / other
            $table->string('status', 20)->default('new')->index();// new → evaluation → quoted → follow_up → won / lost
            $table->foreignId('responsible_id')                   // who works on it (empty = Unassigned)
                  ->nullable()
                  ->index()
                  ->constrained('users')                          // must be a real user
                  ->nullOnDelete();                               // user removed → back to Unassigned
            $table->foreignId('created_by')                       // who entered it (empty for online enquiries)
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->text('remarks')->nullable();                  // anything else
            $table->timestamps();                                 // created_at and updated_at
        });
    }

    // Runs on rollback: removes the table
    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
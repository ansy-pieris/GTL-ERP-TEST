<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the packaging list (one list per service)
    public function up(): void
    {
        Schema::create('packaging_types', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->foreignId('service_id')                       // which service this packaging belongs to
                  ->constrained()                                 // must be a real row in "services"
                  ->restrictOnDelete();                           // a service with packaging can't be deleted
            $table->string('name', 100);                          // e.g. "CTN", "Pallet", "Others"
            $table->boolean('asks_specify')->default(false);      // yes = show a "Please specify" box when picked
            $table->boolean('is_active')->default(true);          // switched off = hidden from new enquiries
            $table->unsignedInteger('sort_order')->default(0);    // position in the list (drag to reorder)
            $table->timestamps();                                 // created_at and updated_at
            $table->unique(['service_id', 'name']);               // no duplicate names inside one service
        });
    }

    // Runs on rollback: removes the table
    public function down(): void
    {
        Schema::dropIfExists('packaging_types');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    public function up(): void                                    // runs on "php artisan migrate"
    {
        Schema::create('service_types', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->foreignId('service_id')                       // which service this type belongs to
                  ->constrained()                                 // must be a real row in "services"
                  ->restrictOnDelete();                           // a service with types can't be deleted
            $table->string('name');                               // e.g. "Cool room"
            $table->boolean('is_active')->default(true);          // switched off = hidden from customers
            $table->unsignedInteger('sort_order')->default(0);    // position in the list (drag to reorder)
            $table->timestamps();                                 // created_at and updated_at
            $table->unique(['service_id', 'name']);               // no duplicate names inside one service
        });
    }

    public function down(): void                                  // runs on rollback
    {
        Schema::dropIfExists('service_types');                    // removes the table
    }
};
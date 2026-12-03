<?php

use Illuminate\Database\Migrations\Migration;   // base class for every migration
use Illuminate\Database\Schema\Blueprint;       // tool for describing columns
use Illuminate\Support\Facades\Schema;          // tool that changes the database

// Creates the service_activities table: the work tasks inside each service (e.g. Warehouse → Pick and pack)
return new class extends Migration
{
    // Runs on "php artisan migrate"
    public function up(): void
    {
        Schema::create('service_activities', function (Blueprint $table) {
            $table->id();                                                                // automatic row ID
            $table->foreignId('service_id')->constrained()->restrictOnDelete();          // which service it belongs to (link to services.id)
            $table->string('name', 100);                                                 // e.g. Pick and pack
            $table->boolean('is_active')->default(true);                                 // switched off = hidden from enquiry forms
            $table->unsignedInteger('sort_order')->default(0);                           // position within its service (drag and drop)
            $table->timestamps();                                                        // created_at and updated_at

            $table->unique(['service_id', 'name']);                                      // no duplicate names within the same service
        });
    }

    // Runs on "php artisan migrate:rollback": removes the table
    public function down(): void
    {
        Schema::dropIfExists('service_activities');
    }
};
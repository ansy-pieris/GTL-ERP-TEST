<?php

use Illuminate\Database\Migrations\Migration;   // base class for every migration
use Illuminate\Database\Schema\Blueprint;       // tool for describing columns
use Illuminate\Support\Facades\Schema;          // tool that changes the database

// Creates the services table (Warehouse, CFS, MCC, Transport, VAS)
return new class extends Migration
{
    // Runs on "php artisan migrate"
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();                                                // automatic row ID
            $table->string('code', 10)->unique();                        // short code, e.g. WH — no duplicates
            $table->string('name', 100);                                 // full name, e.g. Warehouse
            $table->boolean('is_active')->default(true);                 // switched off = hidden from dropdowns
            $table->unsignedInteger('sort_order')->default(0);           // position in dropdowns (drag and drop)
            $table->timestamps();                                        // created_at and updated_at
        });
    }

    // Runs on "php artisan migrate:rollback": removes the table
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
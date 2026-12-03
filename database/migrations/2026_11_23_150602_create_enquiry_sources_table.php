<?php

use Illuminate\Database\Migrations\Migration;   // base class for every migration
use Illuminate\Database\Schema\Blueprint;       // tool for describing columns
use Illuminate\Support\Facades\Schema;          // tool that changes the database

// Creates the enquiry_sources table (Email, Phone, Website, Referral…)
return new class extends Migration
{
    // Runs on "php artisan migrate"
    public function up(): void
    {
        Schema::create('enquiry_sources', function (Blueprint $table) {
            $table->id();                                                // automatic row ID
            $table->string('name', 100)->unique();                       // e.g. Referral — no duplicates
            $table->string('details_mode', 20)->default('none');         // none / optional / required — does the enquiry form ask for more detail?
            $table->boolean('is_active')->default(true);                 // switched off = hidden from dropdowns
            $table->unsignedInteger('sort_order')->default(0);           // position in dropdowns (drag and drop)
            $table->timestamps();                                        // created_at and updated_at
        });
    }

    // Runs on "php artisan migrate:rollback": removes the table
    public function down(): void
    {
        Schema::dropIfExists('enquiry_sources');
    }
};
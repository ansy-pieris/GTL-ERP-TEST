<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the create / drop

return new class extends Migration
{
    // Runs on "php artisan migrate": creates the currencies list (shared by the whole system)
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();                                         // auto number: 1, 2, 3…
            $table->string('code', 3)->unique();                  // 3-letter code, e.g. "USD" (no duplicates)
            $table->string('name', 50);                           // e.g. "US Dollar"
            $table->string('symbol', 10);                         // e.g. "$", "Rs"
            $table->boolean('is_active')->default(true);          // switched off = hidden from dropdowns
            $table->unsignedInteger('sort_order')->default(0);    // position in the list (drag to reorder)
            $table->timestamps();                                 // created_at and updated_at
        });
    }

    // Runs on rollback: removes the table
    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
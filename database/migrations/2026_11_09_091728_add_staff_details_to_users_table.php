<?php

use Illuminate\Database\Migrations\Migration;   // base class for every migration
use Illuminate\Database\Schema\Blueprint;       // tool for describing columns
use Illuminate\Support\Facades\Schema;          // tool that changes the database

// Adds staff details to the existing users table
return new class extends Migration
{
    // Runs on "php artisan migrate": adds the four new columns, placed after "email"
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');          // phone number, can be empty
            $table->string('designation')->nullable()->after('phone');        // job title, can be empty
            $table->string('department', 50)->nullable()->after('designation'); // team, can be empty
            $table->boolean('is_active')->default(true)->after('department');   // can log in? yes by default
        });
    }

    // Runs on "php artisan migrate:rollback": removes the four columns again
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'designation', 'department', 'is_active']);
        });
    }
};
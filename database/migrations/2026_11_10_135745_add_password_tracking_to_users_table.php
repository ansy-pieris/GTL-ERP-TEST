<?php

use Illuminate\Database\Migrations\Migration;   // base class for every migration
use Illuminate\Database\Schema\Blueprint;       // tool for describing columns
use Illuminate\Support\Facades\DB;              // lets us update existing rows
use Illuminate\Support\Facades\Schema;          // tool that changes the database

// Adds password tracking to users: when they last set their own password, and whether they must change it
return new class extends Migration
{
    // Runs on "php artisan migrate"
    public function up(): void
    {
        // Add the two columns, placed after "password"
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('password_set_at')->nullable()->after('password');                    // empty = never set their own password
            $table->boolean('must_change_password')->default(false)->after('password_set_at');      // yes = on a temporary password
        });

        // Existing users have already chosen their own passwords, so mark them as "set" now
        DB::table('users')->update(['password_set_at' => now()]);
    }

    // Runs on "php artisan migrate:rollback": removes the two columns again
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['password_set_at', 'must_change_password']);
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;                     // base class for every migration
use Illuminate\Database\Schema\Blueprint;                         // describes the table changes
use Illuminate\Support\Facades\Schema;                            // runs the changes

// Adds the "checked: not a duplicate" mark to customers
return new class extends Migration
{
    // Run with: php artisan migrate
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->timestamp('not_duplicate_confirmed_at')->nullable()->after('notes');   // when a manager confirmed it (empty = not checked)
            $table->foreignId('not_duplicate_confirmed_by')->nullable()->after('not_duplicate_confirmed_at')
                ->constrained('users')->nullOnDelete();           // who confirmed it (link empties if that user is deleted)
        });
    }

    // Undo with: php artisan migrate:rollback
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('not_duplicate_confirmed_by');   // remove the link and its column
            $table->dropColumn('not_duplicate_confirmed_at');                 // remove the date column
        });
    }
};
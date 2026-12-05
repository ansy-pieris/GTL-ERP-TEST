<?php

use Illuminate\Database\Migrations\Migration;                     // base class for every migration
use Illuminate\Database\Schema\Blueprint;                         // describes the table changes
use Illuminate\Support\Facades\DB;                                // runs a direct update on the table
use Illuminate\Support\Facades\Schema;                            // runs the changes

// Adds "Enquiry received on" — the day the customer actually asked (can be earlier than the day it was entered)
return new class extends Migration
{
    // Run with: php artisan migrate
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->date('enquiry_date')->nullable()->after('channel')->index();   // a date only (no time), indexed for fast sorting
        });

        DB::table('enquiries')                                    // existing enquiries…
            ->whereNull('enquiry_date')
            ->update(['enquiry_date' => DB::raw('DATE(created_at)')]);   // …get the date they were entered
    }

    // Undo with: php artisan migrate:rollback
    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropIndex(['enquiry_date']);                  // remove the index first
            $table->dropColumn('enquiry_date');                   // then the column
        });
    }
};
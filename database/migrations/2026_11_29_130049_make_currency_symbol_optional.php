<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\DB;                                // used in down() to fill empty symbols
use Illuminate\Support\Facades\Schema;                            // runs the change

return new class extends Migration
{
    // Runs on "php artisan migrate": the symbol becomes optional (quotations will show the code instead)
    public function up(): void
    {
        Schema::table('currencies', function (Blueprint $table) {  // change an EXISTING table
            $table->string('symbol', 10)->nullable()->change();     // allow empty — existing symbols are kept
        });
    }

    // Runs on rollback: make the symbol required again (empty ones get the code first, so nothing breaks)
    public function down(): void
    {
        DB::table('currencies')->whereNull('symbol')->update(['symbol' => DB::raw('code')]);  // fill gaps with the code
        Schema::table('currencies', function (Blueprint $table) {
            $table->string('symbol', 10)->nullable(false)->change();                        // required again
        });
    }
};
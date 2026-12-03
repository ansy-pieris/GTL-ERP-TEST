<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the change

return new class extends Migration
{
    // Runs on "php artisan migrate": adds the enquiry form settings to every service
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {   // change an EXISTING table
            $table->boolean('asks_cargo_details')->default(false)->after('sort_order'); // show the cargo rows?
            $table->boolean('asks_period')->default(true)->after('asks_cargo_details'); // show "how long"?
            $table->string('period_label', 100)->nullable()->after('asks_period');      // e.g. "Contract period"
            $table->json('period_units')->nullable()->after('period_label');            // e.g. ["months","years"]
            $table->boolean('allows_ongoing')->default(false)->after('period_units');   // offer "Ongoing"?
            $table->boolean('allows_one_off')->default(false)->after('allows_ongoing'); // offer "One-off"?
        });
    }

    // Runs on rollback: removes the 6 columns again
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'asks_cargo_details', 'asks_period', 'period_label',
                'period_units', 'allows_ongoing', 'allows_one_off',
            ]);
        });
    }
};
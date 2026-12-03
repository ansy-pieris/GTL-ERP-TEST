<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the change

return new class extends Migration
{
    // Runs on "php artisan migrate": adds "How they found us" to every customer (asked once, for the company)
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {  // change an EXISTING table
            $table->foreignId('enquiry_source_id')                // which source: Referral, Social media…
                  ->nullable()                                    // can be empty
                  ->after('billing_currency_id')
                  ->constrained('enquiry_sources')                // must be a real enquiry source
                  ->restrictOnDelete();                           // a source in use can't be deleted
            $table->string('enquiry_source_details', 255)->nullable()->after('enquiry_source_id'); // e.g. "Referred by Mr. Silva"
        });
    }

    // Runs on rollback: removes the 2 columns (the link first, then the columns)
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('enquiry_source_id'); // removes the link and the column
            $table->dropColumn('enquiry_source_details');
        });
    }
};
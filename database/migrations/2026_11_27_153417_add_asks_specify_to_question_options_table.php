<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the change

return new class extends Migration
{
    // Runs on "php artisan migrate": adds the "Ask customer to specify" switch to every option
    public function up(): void
    {
        Schema::table('question_options', function (Blueprint $table) {   // change an EXISTING table (not create)
            $table->boolean('asks_specify')->default(false)->after('label'); // yes = show a "Please specify" box; existing options start as no
        });
    }

    // Runs on rollback: removes just that column
    public function down(): void
    {
        Schema::table('question_options', function (Blueprint $table) {
            $table->dropColumn('asks_specify');
        });
    }
};
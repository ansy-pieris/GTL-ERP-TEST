<?php

use Illuminate\Database\Migrations\Migration;                     // base class for migrations
use Illuminate\Database\Schema\Blueprint;                         // used to describe columns
use Illuminate\Support\Facades\Schema;                            // runs the change

return new class extends Migration
{
    // Runs on "php artisan migrate": adds attachments (files) to enquiries
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {  // change an EXISTING table
            $table->json('attachments')->nullable()->after('remarks');           // where each file is stored (random names)
            $table->json('attachment_names')->nullable()->after('attachments');  // the original file names staff see
        });
    }

    // Runs on rollback: removes the 2 columns
    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['attachments', 'attachment_names']);
        });
    }
};
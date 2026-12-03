<?php

use Illuminate\Database\Migrations\Migration;   // base class for every migration
use Illuminate\Database\Schema\Blueprint;       // tool for describing columns
use Illuminate\Support\Facades\DB;              // lets us read and update existing rows
use Illuminate\Support\Facades\Schema;          // tool that changes the database

// Upgrades the activity_log table from Spatie Activitylog v4 to v5 (based on Spatie's upgrade guide)
return new class extends Migration
{
    // Runs on "php artisan migrate"
    public function up(): void
    {
        // 1 & 2: add the new "attribute_changes" column, remove the old "batch_uuid" column
        Schema::table('activity_log', function (Blueprint $table) {
            $table->json('attribute_changes')->nullable()->after('causer_id');
            $table->dropColumn('batch_uuid');
        });

        // 3: move existing change records ("attributes" and "old") from "properties" into "attribute_changes"
        DB::table('activity_log')
            ->where(fn ($query) => $query->whereNotNull('properties->attributes')->orWhereNotNull('properties->old'))
            ->eachById(function ($row) {
                $properties = json_decode($row->properties, true);
                $changes = array_intersect_key($properties, array_flip(['attributes', 'old']));    // the change records
                $remaining = array_diff_key($properties, array_flip(['attributes', 'old']));       // anything else stays

                DB::table('activity_log')->where('id', $row->id)->update([
                    'attribute_changes' => empty($changes) ? null : json_encode($changes),
                    'properties' => empty($remaining) ? null : json_encode($remaining),
                ]);
            });
    }

    // Runs on "php artisan migrate:rollback": puts the old structure back (moved records stay in attribute_changes)
    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->uuid('batch_uuid')->nullable();
            $table->dropColumn('attribute_changes');
        });
    }
};
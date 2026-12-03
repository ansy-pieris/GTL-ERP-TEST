<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;                           // base class for every seeder

// The "run everything" seeder: php artisan db:seed runs this, and it calls the others in order
class DatabaseSeeder extends Seeder
{
    // Fills an empty database with the starting data GlobalOne needs
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,             // 1. roles + permissions (must be first)
            ServiceSeeder::class,                         // 2. services: WH, CFS, MCC, TR, VAS
            ServiceSettingsSeeder::class,                 // 3. enquiry form settings per service (needs services)
            ServiceTypeSeeder::class,                     // 4. types per service (needs services)
            ServiceActivitySeeder::class,                 // 5. activities per service (needs services)
            PackagingTypeSeeder::class,                   // 6. packaging per service — CFS only (needs services)
            EnquirySourceSeeder::class,                   // 7. enquiry sources (Referral, Social media…)
            CurrencySeeder::class,                        // 8. NEW: currencies — LKR, USD
        ]);
    }
}
<?php

namespace Database\Seeders;                                       // where seeders live

use App\Models\Service;                                           // to find the service by code
use App\Models\ServiceType;                                       // the types we're adding
use Illuminate\Database\Seeder;                                   // base seeder class

class ServiceTypeSeeder extends Seeder
{
    public function run(): void                                   // runs on db:seed
    {
        $types = [                                                // service code => its starting types
            'WH' => ['Ambient', 'Cool room', 'Office', 'Yard'],   // Warehouse rent (from the team's sheet)
        ];                                                        // CFS / MCC / TR / VAS: none yet, staff add later

        foreach ($types as $code => $names) {                     // go through each service
            $service = Service::where('code', $code)->first();    // find it by its code
            if (! $service) continue;                             // skip if that service doesn't exist

            foreach ($names as $i => $name) {                     // go through its types
                ServiceType::firstOrCreate(                       // add only if not already there (safe to rerun)
                    ['service_id' => $service->id, 'name' => $name],
                    ['sort_order' => $i + 1, 'is_active' => true],// order as written above
                );
            }
        }
    }
}
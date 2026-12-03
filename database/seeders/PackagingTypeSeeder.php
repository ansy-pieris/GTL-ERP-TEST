<?php

namespace Database\Seeders;                                       // where seeders live

use App\Models\PackagingType;                                     // the packaging we're adding
use App\Models\Service;                                           // to find the service by code
use Illuminate\Database\Seeder;                                   // base seeder class

// Starting packaging list — CFS only (from the team's sheet); other services start empty for staff to fill
class PackagingTypeSeeder extends Seeder
{
    public function run(): void                                   // runs on db:seed
    {
        $lists = [                                                // service code => [name => asks to specify?]
            'CFS' => [
                'CTN'    => false,
                'PCS'    => false,
                'Pallet' => false,
                'Bags'   => false,
                'Bins'   => false,
                'Rolls'  => false,
                'GOH'    => false,
                'Bales'  => false,
                'CBM'    => false,
                'Others' => true,                                 // "Others" shows a "Please specify" box
            ],
        ];

        foreach ($lists as $code => $items) {                     // go through each service
            $service = Service::where('code', $code)->first();    // find it by its code
            if (! $service) continue;                             // skip if that service doesn't exist

            $i = 0;                                               // position counter
            foreach ($items as $name => $asksSpecify) {           // go through its packaging
                PackagingType::firstOrCreate(                     // add only if not already there (safe to rerun)
                    ['service_id' => $service->id, 'name' => $name],
                    ['asks_specify' => $asksSpecify, 'is_active' => true, 'sort_order' => ++$i], // order as written above
                );
            }
        }
    }
}
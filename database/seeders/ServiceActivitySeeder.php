<?php

namespace Database\Seeders;

use App\Models\Service;                       // the Service model
use App\Models\ServiceActivity;               // the ServiceActivity model
use Illuminate\Database\Seeder;               // base class for seeders

// Starting activities for each service (examples until operations confirms). Safe to run again.
class ServiceActivitySeeder extends Seeder
{
    public function run(): void
    {
        // Service code => its activities, in display order
        $activities = [
            'WH'  => ['Storage', 'Inbound handling', 'Outbound handling', 'Pick and pack', 'Stock counting', 'Cross-docking', 'Returns handling'],
            'CFS' => ['Container destuffing', 'Container stuffing', 'Loose cargo handling', 'CFS storage'],
            'MCC' => ['Cargo receiving', 'Consolidation', 'Deconsolidation', 'Re-export handling'],
            'TR'  => ['Local delivery', 'Outstation delivery', 'Container haulage', 'Distribution'],
            'VAS' => ['Labelling', 'Barcode labelling', 'Price tagging', 'Stickering', 'Kitting', 'De-kitting', 'Repacking', 'Bundling',
                      'Shrink wrapping', 'Stretch wrapping', 'Palletizing', 'Strapping', 'Quality inspection', 'Leaflet insertion', 'Batch / expiry marking'],
        ];

        foreach ($activities as $code => $names) {
            $service = Service::where('code', $code)->first();

            // Skip if this service code doesn't exist (e.g. it was renamed)
            if (! $service) {
                continue;
            }

            // Add each activity only if this service doesn't already have one with that name
            foreach ($names as $name) {
                ServiceActivity::firstOrCreate(['service_id' => $service->id, 'name' => $name]);
            }
        }
    }
}
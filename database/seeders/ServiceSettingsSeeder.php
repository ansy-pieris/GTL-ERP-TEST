<?php

namespace Database\Seeders;                                       // where seeders live

use App\Models\Service;                                           // the services we're updating
use Illuminate\Database\Seeder;                                   // base seeder class

// Starting enquiry form settings for each service (staff can change them any time)
class ServiceSettingsSeeder extends Seeder
{
    public function run(): void                                   // runs on db:seed
    {
        $settings = [                                             // service code => its settings
            'WH' => [                                             // Warehouse rent
                'asks_cargo_details' => false,                    // the team's Rent sheet has no cargo rows
                'asks_period'        => true,
                'period_label'       => 'Contract period',
                'period_units'       => ['months', 'years'],
                'allows_ongoing'     => false,
                'allows_one_off'     => false,
            ],
            'CFS' => [
                'asks_cargo_details' => true,                     // the team's CFS sheet has cargo specification
                'asks_period'        => true,
                'period_label'       => 'Expected storage duration',
                'period_units'       => ['days', 'weeks'],
                'allows_ongoing'     => false,
                'allows_one_off'     => false,
            ],
            'MCC' => [
                'asks_cargo_details' => false,                    // staff switch on when they know MCC's needs
                'asks_period'        => true,
                'period_label'       => 'Expected dwell time',
                'period_units'       => ['days'],
                'allows_ongoing'     => false,
                'allows_one_off'     => false,
            ],
            'TR' => [                                             // Transport
                'asks_cargo_details' => false,                    // staff switch on when ready
                'asks_period'        => true,
                'period_label'       => 'Duration',
                'period_units'       => ['weeks', 'months'],
                'allows_ongoing'     => true,                     // regular deliveries
                'allows_one_off'     => true,                     // a single trip
            ],
            'VAS' => [
                'asks_cargo_details' => false,
                'asks_period'        => true,
                'period_label'       => 'Duration',
                'period_units'       => ['days', 'months'],
                'allows_ongoing'     => true,                     // regular work
                'allows_one_off'     => true,                     // a single job
            ],
        ];

        foreach ($settings as $code => $values) {                 // go through each service
            Service::where('code', $code)->first()?->update($values); // update it if it exists (skip if not)
        }
    }
}
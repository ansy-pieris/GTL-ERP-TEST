<?php

namespace Database\Seeders;

use App\Models\Service;                       // the Service model
use Illuminate\Database\Seeder;               // base class for seeders

// Starting services. Safe to run again: adds missing ones, never changes ones admins have edited.
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        // Code => name, in display order
        $services = [
            'WH'  => 'Warehouse',
            'CFS' => 'CFS',
            'MCC' => 'MCC',
            'TR'  => 'Transport',
            'VAS' => 'VAS',
        ];

        // Find each by code; create it only if it doesn't exist yet (new ones go to the end automatically)
        foreach ($services as $code => $name) {
            Service::firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
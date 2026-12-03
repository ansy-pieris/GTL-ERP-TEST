<?php

namespace Database\Seeders;

use App\Models\EnquirySource;                 // the EnquirySource model
use Illuminate\Database\Seeder;               // base class for seeders

// Starting enquiry sources. Safe to run again: adds missing ones, never changes ones admins have edited.
class EnquirySourceSeeder extends Seeder
{
    public function run(): void
    {
        // Name => "ask for details" setting, in display order
        $sources = [
            'Email'        => 'none',
            'Phone'        => 'none',
            'Website'      => 'none',
            'Referral'     => 'optional',        // who referred them?
            'Walk-in'      => 'none',
            'Social media' => 'optional',        // which platform?
            'Other'        => 'optional',        // what was it?
        ];

        // Find each by name; create it only if it doesn't exist yet (new ones go to the end automatically)
        foreach ($sources as $name => $detailsMode) {
            EnquirySource::firstOrCreate(['name' => $name], ['details_mode' => $detailsMode]);
        }
    }
}
<?php

namespace Database\Seeders;                                       // where seeders live

use App\Models\Currency;                                          // the currencies we're adding
use Illuminate\Database\Seeder;                                   // base seeder class

// Starting currencies — the ones GTL mostly uses (symbols included, so nobody has to type them)
class CurrencySeeder extends Seeder
{
    public function run(): void                                   // runs on db:seed
    {
        $currencies = [                                           // code => [name, symbol]
            'LKR' => ['Sri Lankan Rupee', 'Rs'],
            'USD' => ['US Dollar', '$'],
            'EUR' => ['Euro', '€'],                               // NEW
            'GBP' => ['British Pound', '£'],                      // NEW
        ];

        $i = 0;                                                   // position counter
        foreach ($currencies as $code => [$name, $symbol]) {      // go through each currency
            Currency::firstOrCreate(                              // add only if not already there (safe to rerun)
                ['code' => $code],
                ['name' => $name, 'symbol' => $symbol, 'is_active' => true, 'sort_order' => ++$i],
            );
        }
    }
}
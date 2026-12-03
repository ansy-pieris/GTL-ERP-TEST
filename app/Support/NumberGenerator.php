<?php

namespace App\Support;                                            // small helper tools live here

use Illuminate\Support\Facades\DB;                                // database access and transactions
use InvalidArgumentException;                                     // the error used for an unknown type

// The "number machine": hands out CUS-0001, ENQ-2026-0001, QUO-2026-0001… — never the same number twice
class NumberGenerator
{
    // Settings per type: prefix, whether the count restarts every year, and how many digits (4 = 0001)
    public const FORMATS = [
        'customer'  => ['prefix' => 'CUS', 'yearly' => false, 'digits' => 4],   // CUS-0001 (never resets)
        'enquiry'   => ['prefix' => 'ENQ', 'yearly' => true,  'digits' => 4],   // ENQ-2026-0001 (restarts each year)
        'quotation' => ['prefix' => 'QUO', 'yearly' => true,  'digits' => 4],   // QUO-2026-0001 (restarts each year)
    ];

    // Hand out the NEXT number for a type (this uses it up), e.g. NumberGenerator::next('customer') → "CUS-0013"
    public static function next(string $type): string
    {
        $format = static::format($type);                          // settings for this type (stops if the type is unknown)
        $year = $format['yearly'] ? (int) now()->year : 0;        // this year (Colombo time), or 0 if it never resets

        return DB::transaction(function () use ($type, $year, $format) {   // all together, or not at all
            DB::table('number_sequences')->insertOrIgnore([       // create the counter if it doesn't exist yet
                'type' => $type,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('number_sequences')              // read the counter…
                ->where('type', $type)
                ->where('year', $year)
                ->lockForUpdate()                                 // …and LOCK it so nobody else reads it until we're done
                ->first();

            $number = $counter->last_number + 1;                  // the next number

            DB::table('number_sequences')                         // save it as the new "last number"
                ->where('id', $counter->id)
                ->update(['last_number' => $number, 'updated_at' => now()]);

            return static::build($format, $year, $number);        // e.g. "CUS-0013"
        });
    }

    // Show what the next number WOULD be, without using it up (for testing / showing on a form)
    public static function preview(string $type): string
    {
        $format = static::format($type);                          // settings for this type
        $year = $format['yearly'] ? (int) now()->year : 0;        // same year rule as next()

        $last = DB::table('number_sequences')                     // the current last number (0 if no counter yet)
            ->where('type', $type)
            ->where('year', $year)
            ->value('last_number') ?? 0;

        return static::build($format, $year, $last + 1);          // the number next() would hand out
    }

    // Look up a type's settings — a clear error if the type is misspelled
    protected static function format(string $type): array
    {
        if (! isset(static::FORMATS[$type])) {
            throw new InvalidArgumentException("Unknown number type: {$type}");
        }

        return static::FORMATS[$type];
    }

    // Put the pieces together: PREFIX-[YEAR-]0001
    protected static function build(array $format, int $year, int $number): string
    {
        $digits = str_pad((string) $number, $format['digits'], '0', STR_PAD_LEFT);   // 13 → "0013"

        return $format['yearly']
            ? "{$format['prefix']}-{$year}-{$digits}"             // ENQ-2026-0013
            : "{$format['prefix']}-{$digits}";                    // CUS-0013
    }
}
<?php

namespace App\Support;                                            // small helper tools live here

use App\Models\Customer;                                          // the companies we search
use App\Models\Enquiry;                                           // the enquiry being checked
use Illuminate\Support\Collection;                                // a list of records

// Finds companies with similar names — used to warn about possible duplicates from the online form
class CustomerMatcher
{
    // Companies whose name contains the whole name, or its first meaningful word (4+ letters)
    public static function similarTo(?string $name, ?int $exceptId = null, int $limit = 3): Collection
    {
        $name = trim((string) $name);                             // remove spaces at the start / end
        if (mb_strlen($name) < 3) return collect();               // too short to compare

        $firstWord = collect(explode(' ', $name))->first(fn ($w) => mb_strlen($w) >= 4) ?? $name;   // e.g. "Lanka"

        return Customer::query()
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))    // skip the company itself
            ->where(fn ($q) => $q
                ->where('company_name', 'like', '%' . $name . '%')      // the whole name…
                ->orWhere('company_name', 'like', '%' . $firstWord . '%'))  // …or its first meaningful word
            ->limit($limit)                                       // only a few
            ->get();
    }

    // The warning for an enquiry — only for an ONLINE enquiry that created a NEW company with a similar name
    public static function warningFor(Enquiry $enquiry): ?string
    {
        $customer = $enquiry->customer;                           // the enquiry's company
        if ($enquiry->channel !== 'online' || ! $customer) return null;   // only online enquiries
        if (filled($customer->not_duplicate_confirmed_at)) return null;   // NEW: a manager already confirmed it's a different company
        if ($customer->enquiries()->count() > 1) return null;             // an existing company (recognised by email) → fine

        $matches = static::similarTo($customer->company_name, $customer->id);   // look for similar names
        if ($matches->isEmpty()) return null;                     // nothing similar → no warning

        return 'Possibly the same as ' . $matches
            ->map(fn (Customer $c) => "{$c->company_name} ({$c->customer_code})")   // e.g. "Abans Ltd (CUS-0004)"
            ->join(', ');                                         // joined with commas
    }
}
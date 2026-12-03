<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// A person at a customer company (e.g. ABC Garments → Nimal Perera, Logistics Manager)
#[Fillable(['customer_id', 'name', 'designation', 'phone', 'email', 'contact_type', 'is_primary', 'is_active'])]
class Contact extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // The 4 contact types: saved value => name shown on screen
    public const TYPES = [
        'main'       => 'Main',                           // general contact
        'billing'    => 'Billing',                        // invoices and payments
        'operations' => 'Operations',                     // day-to-day work
        'other'      => 'Other',
    ];

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',                    // stored 1/0 → true/false
            'is_active'  => 'boolean',                    // stored 1/0 → true/false
        ];
    }

    // The company this person works for ($contact->customer->company_name = "ABC Garments")
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // The automatic "primary contact" rules
    protected static function booted(): void
    {
        // Just before a NEW contact is saved: the customer's first contact becomes primary automatically
        static::creating(function (Contact $contact) {
            $hasOthers = static::where('customer_id', $contact->customer_id)->exists();
            if (! $hasOthers) {
                $contact->is_primary = true;
            }
        });

        // Just AFTER any contact is saved: if it's primary, un-mark every other contact of the same customer
        static::saved(function (Contact $contact) {
            if ($contact->is_primary) {
                static::where('customer_id', $contact->customer_id)
                    ->whereKeyNot($contact->getKey())     // everyone except this one
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }
        });
    }

    // Activity log settings: record these fields, only when they actually change, under the "customers" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['customer_id', 'name', 'designation', 'phone', 'email', 'contact_type', 'is_primary', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('customers');                    // together with the company's changes
    }
}
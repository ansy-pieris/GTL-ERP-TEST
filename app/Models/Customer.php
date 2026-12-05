<?php

namespace App\Models;                                     // where this class lives

use App\Notifications\AccountManagerAssigned;             // NEW: the "you are now the account manager" alert
use App\Support\NumberGenerator;                          // the number machine (CUS-0001…)
use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Illuminate\Database\Eloquent\Relations\HasMany;       // "has many" link type
use Illuminate\Database\Eloquent\Relations\HasOne;        // "has one" link type
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// A company GTL deals with — created at the first enquiry (as Prospect), becomes Customer at confirmation
#[Fillable([                                              // customer_code is NOT here on purpose: only the system sets it
    'company_name', 'status', 'account_manager_id', 'billing_currency_id', 'is_intercompany',
    'enquiry_source_id', 'enquiry_source_details',        // how they found us
    'registered_name', 'registered_address', 'billing_address', 'business_registration_no', 'tax_number', 'notes',
])]
class Customer extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // The 3 statuses: saved value => name shown on screen
    public const STATUSES = [
        'prospect' => 'Prospect',                         // enquired, not confirmed yet
        'customer' => 'Customer',                         // confirmed at least one quotation
        'inactive' => 'Inactive',                         // no longer doing business
    ];

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'is_intercompany' => 'boolean',               // stored 1/0 → true/false
        ];
    }

    // The GTL user who looks after this customer ($customer->accountManager->name = "Peter")
    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');   // column named because it isn't "user_id"
    }

    // The currency this customer is billed in ($customer->billingCurrency->code = "USD")
    public function billingCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'billing_currency_id'); // column named because it isn't "currency_id"
    }

    // How this company found us ($customer->enquirySource->name = "Referral")
    public function enquirySource(): BelongsTo
    {
        return $this->belongsTo(EnquirySource::class);
    }

    // The people at this company — primary first, then A to Z
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderByDesc('is_primary')->orderBy('name');
    }

    // The one primary contact ($customer->primaryContact->name = "Nimal Perera")
    public function primaryContact(): HasOne
    {
        return $this->hasOne(Contact::class)->where('is_primary', true);
    }

    // This company's enquiries — newest first
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class)->latest();
    }

    // NEW: tell the account manager "this company is now yours" — unless they did it themselves
    public function notifyNewAccountManager(): void
    {
        if (blank($this->account_manager_id)) return;             // no account manager (e.g. a new online customer)
        if ((int) $this->account_manager_id === (int) auth()->id()) return;   // you set yourself → no alert

        $person = User::find($this->account_manager_id);          // looked up fresh (never an old, cached name)
        if (! $person || ! $person->is_active) return;            // missing or switched off → no alert

        $person->notify(new AccountManagerAssigned($this, auth()->user()?->name));   // email + bell, "set by Peter"
    }

    // Automatic rules
    protected static function booted(): void
    {
        // Just before a NEW customer is saved — however it's created (the New enquiry form, the online form)
        static::creating(function (Customer $customer) {
            if (blank($customer->customer_code)) {        // no code yet → ask the number machine
                $customer->customer_code = NumberGenerator::next('customer');   // e.g. CUS-0001
            }
            if (blank($customer->billing_currency_id)) {  // no currency picked → use LKR
                $customer->billing_currency_id = Currency::where('code', 'LKR')->value('id');
            }
        });

        // NEW: just after a NEW customer is saved — alert the account manager (skipped when it's the creator)
        static::created(function (Customer $customer) {
            $customer->notifyNewAccountManager();
        });

        // NEW: just after a customer is CHANGED — if the account manager changed, alert the new one
        static::updated(function (Customer $customer) {
            if ($customer->wasChanged('account_manager_id')) {   // only when it actually changed
                $customer->notifyNewAccountManager();
            }
        });
    }

    // Activity log settings: record these fields, only when they actually change, under the "customers" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'customer_code', 'company_name', 'status', 'account_manager_id', 'billing_currency_id', 'is_intercompany',
                'enquiry_source_id', 'enquiry_source_details',
                'registered_name', 'registered_address', 'billing_address', 'business_registration_no', 'tax_number', 'notes',
            ])
            ->logOnlyDirty()                              // only fields that changed
            ->dontLogEmptyChanges()                       // skip saves that changed nothing
            ->useLogName('customers');                    // its own log group, easy to find
    }
}
<?php

namespace App\Models;                                     // where this class lives

use App\Notifications\EnquiryAssigned;                    // NEW: the "assigned to you" alert
use App\Support\NumberGenerator;                          // the number machine (ENQ-2026-0001…)
use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Illuminate\Database\Eloquent\Relations\HasMany;       // "has many" link type
use Illuminate\Support\Facades\Storage;                   // used to delete files
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// One request for GTL's services from a customer (ENQ-2026-0001)
#[Fillable([                                              // enquiry_no and created_by: system only
    'customer_id', 'contact_id', 'channel', 'enquiry_date', 'status', 'responsible_id', 'remarks',
    'attachments', 'attachment_names',
])]
class Enquiry extends Model
{
    use LogsActivity;                                     // record every change in the activity log

    // How the enquiry reached GTL: saved value => name shown on screen
    public const CHANNELS = [
        'online'   => 'Online form',                      // set only by the customer's online form
        'walk_in'  => 'Walk-in',
        'phone'    => 'Phone',
        'email'    => 'Email',
        'whatsapp' => 'WhatsApp',
        'other'    => 'Other',
    ];

    // The channels staff can pick when entering an enquiry by hand (not "Online form")
    public const STAFF_CHANNELS = ['walk_in', 'phone', 'email', 'whatsapp', 'other'];

    // The stages of an enquiry: saved value => name shown on screen
    public const STATUSES = [
        'new'        => 'New',                            // just entered (step 6)
        'evaluation' => 'Evaluation',                     // operations / finance checking (step 7)
        'quoted'     => 'Quoted',                         // quotation sent (step 8)
        'follow_up'  => 'Follow-up',                      // chasing the customer (step 9)
        'won'        => 'Won',                            // customer accepted (step 10)
        'lost'       => 'Lost',                           // customer declined (step 10)
    ];

    // From these stages on, the enquiry can't be edited (changes go through a revision in step 8)
    public const LOCKED_STATUSES = ['quoted', 'follow_up', 'won', 'lost'];

    // How columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'enquiry_date'     => 'date',                 // stored date ↔ a real date (for "20 Nov 2026")
            'attachments'      => 'array',                // stored text ↔ a real list of file paths
            'attachment_names' => 'array',                // stored text ↔ a real list of original names
        ];
    }

    // The company that enquired ($enquiry->customer->company_name)
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // The person who sent it ($enquiry->contact->name)
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    // Who works on it ($enquiry->responsible->name) — empty = Unassigned
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');  // column named because it isn't "user_id"
    }

    // Who entered it ($enquiry->creator->name) — empty for online enquiries
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');      // column named because it isn't "user_id"
    }

    // The service blocks of this enquiry, in block order
    public function serviceBlocks(): HasMany
    {
        return $this->hasMany(EnquiryService::class)->orderBy('sort_order');
    }

    // Is it Quoted or later? (then it can't be edited)
    public function isLocked(): bool
    {
        return in_array($this->status, static::LOCKED_STATUSES);
    }

    // NEW: tell the responsible person "this enquiry is now yours" — unless they did it themselves
    public function notifyNewResponsible(): void
    {
        if (blank($this->responsible_id)) return;                 // nobody responsible (e.g. a new online enquiry)
        if ((int) $this->responsible_id === (int) auth()->id()) return;   // you assigned yourself → no alert

        $person = User::find($this->responsible_id);              // looked up fresh (never an old, cached name)
        if (! $person || ! $person->is_active) return;            // missing or switched off → no alert

        $person->notify(new EnquiryAssigned($this, auth()->user()?->name));   // email + bell, "assigned by Peter"
    }

    // Automatic rules
    protected static function booted(): void
    {
        // Just before a NEW enquiry is saved
        static::creating(function (Enquiry $enquiry) {
            if (blank($enquiry->enquiry_no)) {                     // no number yet → ask the number machine
                $enquiry->enquiry_no = NumberGenerator::next('enquiry');   // e.g. ENQ-2026-0001
            }
            if (blank($enquiry->enquiry_date)) {                   // no date given (e.g. the online form) → today
                $enquiry->enquiry_date = today();
            }
            if (blank($enquiry->created_by) && auth()->check()) {  // entered by a logged-in staff member → remember who
                $enquiry->created_by = auth()->id();
            }
            if ($enquiry->channel !== 'online' && blank($enquiry->responsible_id)) {  // entered by staff → they're responsible
                $enquiry->responsible_id = $enquiry->created_by;
            }                                                      // online → stays empty = Unassigned
        });

        // NEW: just after a NEW enquiry is saved — alert the responsible person (skipped when it's the creator)
        static::created(function (Enquiry $enquiry) {
            $enquiry->notifyNewResponsible();
        });

        // NEW: just after an enquiry is CHANGED — if the responsible person changed, alert the new one
        static::updated(function (Enquiry $enquiry) {
            if ($enquiry->wasChanged('responsible_id')) {          // only when the responsible person actually changed
                $enquiry->notifyNewResponsible();
            }
        });

        // Just after an enquiry is DELETED (Super Admin) → remove its files from the server too
        // (its blocks, answers, cargo rows and activities are removed by the database automatically)
        static::deleted(function (Enquiry $enquiry) {
            if (! empty($enquiry->attachments)) {                  // it had files…
                Storage::disk('local')->delete($enquiry->attachments);   // …delete them from the private storage
            }
        });
    }

    // Activity log settings: record these fields, only when they actually change, under the "enquiries" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'enquiry_no', 'customer_id', 'contact_id', 'channel', 'enquiry_date', 'status', 'responsible_id', 'created_by', 'remarks',
                'attachment_names',
            ])
            ->logOnlyDirty()                              // only fields that changed
            ->dontLogEmptyChanges()                       // skip saves that changed nothing
            ->useLogName('enquiries');                    // its own log group
    }
}
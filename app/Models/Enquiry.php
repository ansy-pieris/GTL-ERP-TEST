<?php

namespace App\Models;

use App\Support\NumberGenerator;                          // the number machine (ENQ-2026-0001…)
use Illuminate\Database\Eloquent\Attributes\Fillable;     // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Model;                   // base class for every model
use Illuminate\Database\Eloquent\Relations\BelongsTo;     // "belongs to" link type
use Illuminate\Database\Eloquent\Relations\HasMany;       // NEW: "has many" link type
use Illuminate\Support\Facades\Storage;                   // used to delete files
use Spatie\Activitylog\Models\Concerns\LogsActivity;      // switches on the activity log for this model
use Spatie\Activitylog\Support\LogOptions;                // settings for what gets logged

// One request for GTL's services from a customer (ENQ-2026-0001)
#[Fillable([                                              // enquiry_no and created_by: system only
    'customer_id', 'contact_id', 'channel', 'status', 'responsible_id', 'remarks',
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

    // NEW: the service blocks of this enquiry, in block order
    public function serviceBlocks(): HasMany
    {
        return $this->hasMany(EnquiryService::class)->orderBy('sort_order');
    }

    // Is it Quoted or later? (then it can't be edited)
    public function isLocked(): bool
    {
        return in_array($this->status, static::LOCKED_STATUSES);
    }

    // Automatic rules
    protected static function booted(): void
    {
        // Just before a NEW enquiry is saved
        static::creating(function (Enquiry $enquiry) {
            if (blank($enquiry->enquiry_no)) {                     // no number yet → ask the number machine
                $enquiry->enquiry_no = NumberGenerator::next('enquiry');   // e.g. ENQ-2026-0001
            }
            if (blank($enquiry->created_by) && auth()->check()) {  // entered by a logged-in staff member → remember who
                $enquiry->created_by = auth()->id();
            }
            if ($enquiry->channel !== 'online' && blank($enquiry->responsible_id)) {  // entered by staff → they're responsible
                $enquiry->responsible_id = $enquiry->created_by;
            }                                                      // online → stays empty = Unassigned
        });

        // Just after an enquiry is DELETED (Super Admin) → remove its files from the server too
        // (its blocks, answers, cargo rows and activities are removed by the database automatically)
        static::deleted(function (Enquiry $enquiry) {
            if (! empty($enquiry->attachments)) {
                Storage::disk('local')->delete($enquiry->attachments);
            }
        });
    }

    // Activity log settings: record these fields, only when they actually change, under the "enquiries" log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'enquiry_no', 'customer_id', 'contact_id', 'channel', 'status', 'responsible_id', 'created_by', 'remarks',
                'attachment_names',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('enquiries');                    // its own log group
    }
}
<?php

namespace App\Livewire;                                           // our own Livewire pages live here

use App\Filament\Resources\Enquiries\Schemas\ServiceBlocksSection; // the SAME service blocks box as the staff form
use App\Models\Contact;                                           // to find or add the person
use App\Models\Customer;                                          // to add a new company
use App\Models\Enquiry;                                           // the enquiry being created
use App\Models\EnquirySource;                                     // "How did you hear about us?"
use App\Models\User;                                              // the managers to alert
use App\Notifications\EnquiryReceived;                            // the customer's email
use App\Notifications\NewOnlineEnquiry;                           // the managers' email + bell
use App\Support\EnquiryBlocks;                                    // saves the service blocks
use Filament\Actions\Action;                                      // NEW: to rename / recolour the Next and Back buttons
use Filament\Actions\Concerns\InteractsWithActions;               // lets the form's buttons work (Add another service, Next…)
use Filament\Actions\Contracts\HasActions;                        // "this page has buttons"
use Filament\Forms\Components\Checkbox;                           // the consent tick
use Filament\Forms\Components\FileUpload;                         // attachments
use Filament\Forms\Components\Select;                             // dropdown
use Filament\Forms\Components\TextInput;                          // text box
use Filament\Forms\Components\Textarea;                           // multi-line text box
use Filament\Schemas\Components\Section;                          // a titled box
use Filament\Schemas\Components\Utilities\Get;                    // reads another field's current value
use Filament\Schemas\Components\Wizard;                           // NEW: the step-by-step form
use Filament\Schemas\Components\Wizard\Step;                      // NEW: one step of it
use Filament\Schemas\Concerns\InteractsWithSchemas;               // lets the form work on this page
use Filament\Schemas\Contracts\HasSchemas;                        // "this page has a Filament form"
use Filament\Schemas\Schema;                                      // holds the form
use Filament\Support\Icons\Heroicon;                              // icon list
use Illuminate\Support\Facades\Blade;                             // NEW: turns the Submit button's Blade into HTML
use Illuminate\Support\Facades\DB;                                // all-or-nothing database work
use Illuminate\Support\Facades\Notification;                      // sends notifications
use Illuminate\Support\Facades\RateLimiter;                       // counts submissions per connection
use Illuminate\Support\HtmlString;                                // NEW: "this text is ready-made HTML"
use Illuminate\Validation\ValidationException;                    // shows an error message on the form
use Livewire\Attributes\Layout;                                   // which page frame to use
use Livewire\Component;                                           // base class for Livewire pages

// The PUBLIC online enquiry form — no login; submissions land in the Unassigned tab
#[Layout('layouts.public')]                                       // draw inside the public frame (not the staff system)
class PublicEnquiryForm extends Component implements HasSchemas, HasActions
{
    use InteractsWithSchemas;                                     // the form works on this page
    use InteractsWithActions;                                     // the form's buttons work on this page

    public ?array $data = [];                                     // everything the customer types

    public ?string $submittedNo = null;                           // set after submit → shows the thank-you screen

    // When the page opens: start with an empty form (1 empty service block)
    public function mount(): void
    {
        $this->form->fill();
    }

    // The boxes the customer fills in — CHANGED: split into 2 steps
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([

                    // STEP 1 — who they are
                    Step::make('Your details')
                        ->description('About you and your company')   // small text under the step name
                        ->icon(Heroicon::OutlinedUser)            // icon in the step circle
                        ->schema([
                            // 1. Their company
                            Section::make('Your company')
                                ->icon(Heroicon::OutlinedBuildingOffice2)    // green circle icon next to the heading
                                ->schema([
                                    TextInput::make('company_name')->label('Company name')->required()->maxLength(150)
                                        ->prefixIcon(Heroicon::OutlinedBuildingOffice2)   // icon inside the box
                                        ->placeholder('Enter your company name'),
                                ]),

                            // 2. The person filling it in (phone AND email required online)
                            Section::make('Contact person')
                                ->icon(Heroicon::OutlinedUser)
                                ->columns(2)                      // 2 boxes per row
                                ->schema([
                                    TextInput::make('contact_name')->label('Your name')->required()->maxLength(150)
                                        ->prefixIcon(Heroicon::OutlinedUser)
                                        ->placeholder('Enter your name'),
                                    TextInput::make('designation')->label('Designation')->maxLength(100)
                                        ->prefixIcon(Heroicon::OutlinedBriefcase)
                                        ->placeholder('Enter your designation : Optional'),
                                    TextInput::make('phone')->label('Phone')->tel()->required()->maxLength(30)
                                        ->prefixIcon(Heroicon::OutlinedPhone)
                                        ->placeholder('Enter your phone number'),
                                    TextInput::make('email')->label('Email')->email()->required()->maxLength(150)
                                        ->prefixIcon(Heroicon::OutlinedEnvelope)
                                        ->placeholder('Enter your email address'),
                                ]),

                            // 3. How they heard about GTL (+ details if that source asks for them)
                            Section::make('How did you hear about us?')
                                ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                                ->columns(2)                      // dropdown and details side by side
                                ->schema([
                                    Select::make('enquiry_source_id')
                                        ->hiddenLabel()           // the heading is the question
                                        ->placeholder('Select an option')
                                        ->options(fn () => EnquirySource::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id'))
                                        ->live(),                 // show / hide the details box straight away
                                    TextInput::make('enquiry_source_details')
                                        ->hiddenLabel()
                                        ->placeholder('Please tell us more')
                                        ->maxLength(255)
                                        ->visible(fn (Get $get) => (EnquirySource::find($get('enquiry_source_id'))?->details_mode ?? 'none') !== 'none')
                                        ->required(fn (Get $get) => (EnquirySource::find($get('enquiry_source_id'))?->details_mode ?? 'none') === 'required'),
                                ]),
                        ]),

                    // STEP 2 — what they need
                    Step::make('What you need')
                        ->description('Services and details')     // small text under the step name
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->schema([
                            // 4. The service blocks — the SAME box as the staff form (icon added only here)
                            ServiceBlocksSection::make()->icon(Heroicon::OutlinedCog6Tooth),

                            // 5. Remarks + attachments (smaller limits than staff) — CHANGED: folded closed
                            Section::make('Anything else?')
                                ->icon(Heroicon::OutlinedPaperClip)
                                ->description('Optional — remarks and files')   // tells them it's optional while closed
                                ->collapsed()                     // NEW: starts closed; click the heading to open
                                ->schema([
                                    Textarea::make('remarks')->label('Remarks')->rows(3)
                                        ->placeholder('Anything else we should know'),
                                    FileUpload::make('attachments')
                                        ->label('Attachments (optional)')
                                        ->multiple()              // more than one file
                                        ->maxFiles(5)             // up to 5 files online
                                        ->maxSize(5120)           // 5 MB each (in KB)
                                        ->disk(config('filesystems.enquiry_uploads_disk'))           // the server's private storage
                                        ->directory('enquiry-attachments')   // folder inside it
                                        ->visibility('private')   // never public
                                        ->storeFileNamesIn('attachment_names') // remember the original file names
                                        ->acceptedFileTypes([     // allowed file types
                                            'application/pdf',
                                            'application/msword',
                                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                            'application/vnd.ms-excel',
                                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                            'image/jpeg', 'image/png',
                                        ])
                                        ->helperText('PDF, Word, Excel or images — up to 5 files, 5 MB each.'),
                                ]),

                            // 6. Consent — must be ticked (MOVED: right before Submit)
                            Checkbox::make('consent')
                                ->label('I agree that Global Park may contact me about this enquiry.')
                                ->accepted()                      // must be ticked
                                ->validationMessages(['accepted' => 'Please tick this box so we can contact you.']),
                        ]),
                ])
                    ->contained(false)                            // NEW: no extra grey box — your green cards stay as they are
                    ->nextAction(fn (Action $action) => $action->label('Next')->color('success'))      // NEW: green "Next" (checks Step 1 first)
                    ->previousAction(fn (Action $action) => $action->label('Back')->color('gray'))     // NEW: grey "Back" (keeps everything typed)
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                        <x-filament::button type="submit" size="xl" class="gtl-submit" wire:loading.attr="disabled" wire:target="submit">
                            <span wire:loading.remove wire:target="submit">Submit enquiry</span>
                            <span wire:loading wire:target="submit">Sending…</span>
                        </x-filament::button>
                    BLADE))),                                     // NEW: the Submit button — shown only on the last step

                // 7. The trap: invisible to people, but bots fill it in (outside the steps, so it's always there)
                TextInput::make('website')
                    ->hiddenLabel()
                    ->autocomplete('off')                         // browsers won't auto-fill it
                    ->extraInputAttributes(['tabindex' => '-1'])                              // skipped by the keyboard
                    ->extraFieldWrapperAttributes(['style' => 'position:absolute; left:-10000px;', 'aria-hidden' => 'true']),  // moved off screen
            ])
            ->statePath('data');                                   // everything is kept in $data
    }

    // When the customer clicks Submit
    public function submit(): void
    {
        // 1. The trap: a bot filled the hidden box → pretend it worked, save nothing
        if (filled($this->data['website'] ?? null)) {
            $this->submittedNo = 'Received';
            return;
        }

        // 2. Rate limit: 5 submissions per hour per internet connection
        $key = 'public-enquiry:' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'data.consent' => 'Too many enquiries from your connection. Please try again later.',
            ]);
        }

        // 3. Check everything (both steps: required fields, numbers, N/A rules, cargo…)
        $data = $this->form->getState();

        // 4. Save — all or nothing
        $enquiry = DB::transaction(function () use ($data) {
            // Is this person already known? (email belongs to one person → safe to match)
            $contact = Contact::where('email', $data['email'])->first();

            if ($contact) {                                        // known → use their company
                $customerId = $contact->customer_id;
            } else {                                               // new → a new Prospect company + contact
                $customer = Customer::create([
                    'company_name'           => $data['company_name'],
                    'status'                 => 'prospect',
                    'enquiry_source_id'      => $data['enquiry_source_id'] ?? null,
                    'enquiry_source_details' => $data['enquiry_source_details'] ?? null,
                ]);                                               // CUS-… and LKR come from the model; no account manager yet
                $customerId = $customer->id;
                $contact = Contact::create([
                    'customer_id'  => $customerId,
                    'name'         => $data['contact_name'],
                    'designation'  => $data['designation'] ?? null,
                    'phone'        => $data['phone'],
                    'email'        => $data['email'],
                    'contact_type' => 'main',
                    'is_active'    => true,
                ]);                                               // first contact becomes ⭐ automatically
            }

            $enquiry = Enquiry::create([                           // ENQ-… comes from the model; responsible stays empty → Unassigned
                'customer_id'      => $customerId,
                'contact_id'       => $contact->id,
                'channel'          => 'online',
                'remarks'          => $data['remarks'] ?? null,
                'attachments'      => $data['attachments'] ?? [],
                'attachment_names' => $data['attachment_names'] ?? [],
            ]);

            EnquiryBlocks::save($enquiry, $data['blocks'] ?? []);  // the same saving as the staff form

            return $enquiry;
        });

        RateLimiter::hit($key, 3600);                              // count this submission for the next hour

        // 5. The alerts (after saving, so an email problem can never undo a saved enquiry)
        Notification::route('mail', $data['email'])               // the customer isn't a user → send to their email address
            ->notify(new EnquiryReceived($enquiry));

        $managers = User::where('is_active', true)                // active users…
            ->permission('enquiries.assign')                      // …who can assign enquiries (the managers)
            ->get();
        if ($managers->isNotEmpty()) {
            Notification::send($managers, new NewOnlineEnquiry($enquiry));   // email + bell for each manager
        }

        // 6. Show the thank-you screen with the reference number
        $this->submittedNo = $enquiry->enquiry_no;
    }

    // "Send another enquiry" — back to an empty form (it opens on Step 1 again)
    public function startAgain(): void
    {
        $this->submittedNo = null;
        $this->form->fill();
    }

    // Which Blade file draws this page
    public function render()
    {
        return view('livewire.public-enquiry-form');
    }
}
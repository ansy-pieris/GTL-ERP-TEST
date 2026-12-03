{{-- The online enquiry page: the form, or the thank-you screen after submitting --}}
<div class="mx-auto max-w-4xl px-4 py-10 sm:py-14">

    {{-- Brand + title (bigger, white on dark green) --}}
    <div class="mb-10 text-center">
{{-- GTL logo + company name (not the ERP brand) --}}
<div class="flex flex-col items-center gap-4">
    <img src="{{ asset('images/gtl-logo.png') }}" alt="GTL logo" class="h-20 w-auto sm:h-24">   {{-- the logo; a little bigger on laptops --}}
    <h1 class="text-2xl font-semibold tracking-wide text-white sm:text-3xl">Global Transportation &amp; Logistics (Pvt) Ltd</h1>   {{-- company name in white --}}
</div>
        {{-- Page title --}}
        <h2 class="mt-10 text-3xl font-bold tracking-tight text-white sm:text-4xl">Request a quotation</h2>
        {{-- Short line under the title --}}
        <p class="mt-3 text-base text-emerald-100/70 sm:text-lg">Tell us what you need and our team will get back to you.</p>
    </div>

    @if ($submittedNo)
        {{-- THANK-YOU SCREEN — the same dark green glass as the form boxes --}}
        <div class="rounded-2xl bg-emerald-950/70 p-10 text-center shadow-2xl ring-1 shadow-black/40 ring-leaf/25 backdrop-blur-md">
            {{-- Green tick circle --}}
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-leaf text-3xl text-white shadow-lg shadow-leaf/30">✓</div>
            <h2 class="mt-5 text-2xl font-semibold text-white">Thank you, your enquiry has been sent</h2>
            {{-- Show the number only for real enquiries (not the bot trap) --}}
            @if ($submittedNo !== 'Received')
                <p class="mt-3 text-base text-emerald-100/70">Your reference number is</p>
                <p class="mt-1 text-3xl font-bold tracking-wide text-white">{{ $submittedNo }}</p>
            @endif
            <p class="mt-4 text-base text-emerald-100/70">Our team will contact you shortly.</p>
            {{-- Back to an empty form --}}
            <x-filament::button color="gray" size="lg" class="mt-8" wire:click="startAgain">Send another enquiry</x-filament::button>
        </div>
    @else
        {{-- THE FORM — the 2 steps, Next / Back and Submit are all drawn by the form itself --}}
        <form wire:submit="submit" class="space-y-6">
            {{ $this->form }}
        </form>
    @endif

    {{-- Lets the form's buttons show their pop-ups --}}
    <x-filament-actions::modals />
</div>
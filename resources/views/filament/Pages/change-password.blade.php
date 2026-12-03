{{-- The change-password page, inside Filament's normal page layout (sidebar, top bar, heading) --}}
<x-filament-panels::page>

    {{-- Yellow note: only shown when they're on a temporary password from IT --}}
    @if (auth()->user()->must_change_password)
        <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
            You're using a temporary password from IT. Please choose your own password to continue.
        </div>
    @endif

    {{-- The form (fields come from ChangePassword.php) and the Save button; wire:submit runs save() --}}
    <form wire:submit="save" class="max-w-xl space-y-6">
        {{ $this->form }}
        <x-filament::button type="submit">Save new password</x-filament::button>
    </form>

</x-filament-panels::page>
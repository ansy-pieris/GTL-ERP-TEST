<!DOCTYPE html>
<html lang="en">
<head>
    {{-- Page basics: character set, phone-friendly sizing, title, and our GlobalOne theme (colours + Tailwind) --}}
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome to GlobalOne</title>
    @vite('resources/css/filament/admin/theme.css')
</head>

{{-- CHANGED: off-white page background (was dark green), card centred in the middle --}}
<body class="flex min-h-screen items-center justify-center bg-canvas p-4">

    {{-- The white card --}}
    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl ring-1 ring-gray-950/5">

        {{-- Brand and welcome heading --}}
        <div class="mb-6 flex flex-col items-center gap-4 text-center">
            @include('filament.brand')
            <div>
                <h1 class="text-2xl font-bold text-gray-950">Welcome!</h1>
                <p class="mt-1 text-sm text-gray-500">Choose a password to finish setting up your account.</p>
            </div>
        </div>

        {{-- Error messages (expired link, weak password, passwords don't match) --}}
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 ring-1 ring-red-200">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- The form: sends to InvitationController@store; @csrf adds the hidden security code --}}
        <form method="POST" action="{{ route('invitation.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ old('email', $email) }}">

            {{-- Shows which account this is (not editable) --}}
            <div>
                <p class="text-sm font-medium text-gray-700">Account</p>
                <p class="mt-1 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-900 ring-1 ring-gray-200">{{ old('email', $email) }}</p>
            </div>

            {{-- New password and confirmation --}}
            <div>
                <label for="password" class="text-sm font-medium text-gray-700">New password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border-0 px-3 py-2 text-sm ring-1 ring-gray-300 focus:ring-2 focus:ring-leaf focus:outline-none">
            </div>
            <div>
                <label for="password_confirmation" class="text-sm font-medium text-gray-700">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border-0 px-3 py-2 text-sm ring-1 ring-gray-300 focus:ring-2 focus:ring-leaf focus:outline-none">
            </div>

            {{-- The password rules, so people know what's needed before they try --}}
            <ul class="list-inside list-disc text-xs text-gray-500">
                <li>At least 8 characters</li>
                <li>Upper and lower case letters</li>
                <li>At least one number and one symbol</li>
                <li>Not a commonly leaked password</li>
            </ul>

            {{-- Submit button in the brand green --}}
            <button type="submit"
                    class="w-full rounded-lg bg-leaf px-4 py-2.5 text-sm font-semibold text-white hover:bg-leaf/90">
                Set password
            </button>
        </form>
    </div>
</body>
</html>
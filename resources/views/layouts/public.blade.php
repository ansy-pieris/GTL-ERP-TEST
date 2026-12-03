{{-- The page frame for PUBLIC pages (outside the staff system) --}}
<!DOCTYPE html>
<html lang="en" class="dark">                                                {{-- CHANGED: dark mode for all form pieces --}}
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">   {{-- works on phones --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">                   {{-- security token for the form --}}
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700|lora:600,700" rel="stylesheet">
    <title>Request a quotation · Global Transportation & Logistics (Pvt) Ltd</title>
    <link rel="icon" type="image/png" href="{{ asset('images/gtl-logo.png') }}">   {{-- GTL logo in the browser tab --}}
    @filamentStyles                                                          {{-- what Filament's form pieces need --}}
    @vite('resources/css/filament/admin/theme.css')                          {{-- the GlobalOne theme (incl. section 8: public pages) --}}
</head>
<body class="gtl-public min-h-screen antialiased">                           {{-- CHANGED: the wrapper our green public styles look for --}}
    {{ $slot }}                                                              {{-- the page's content goes here --}}
    @filamentScripts                                                         {{-- makes dropdowns, uploads, "add another" work --}}
</body>
</html>
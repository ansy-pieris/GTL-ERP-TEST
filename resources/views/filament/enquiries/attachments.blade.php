{{-- The attachments on the enquiry's View page: original name + a private Download link --}}
@php
    $record = $getRecord();                                         // the enquiry on this page
    $names = $record->attachment_names ?? [];                       // stored path => original file name
@endphp

<ul class="divide-y divide-gray-100 dark:divide-white/5">
    @foreach ($record->attachments ?? [] as $path)
        <li class="flex items-center justify-between gap-3 py-2">
            <span class="truncate text-sm text-gray-950 dark:text-white">{{ $names[$path] ?? basename($path) }}</span>
            {{-- A private link that only works for 5 minutes --}}
            <a href="{{ \Illuminate\Support\Facades\Storage::disk('local')->temporaryUrl($path, now()->addMinutes(5)) }}"
               class="shrink-0 text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                Download
            </a>
        </li>
    @endforeach
</ul>
{{-- The service blocks on the enquiry's View page: one card per block --}}
@php
    $blocks = $getRecord()->serviceBlocks()->with(['answers.options', 'cargoRows', 'activities'])->get();   // everything in one go
    $fmt = fn ($v) => $v === null ? 'N/A' : rtrim(rtrim((string) $v, '0'), '.');                          // 40.00 → 40, empty → N/A
@endphp

<div class="space-y-4">
    @forelse ($blocks as $block)
        {{-- One block --}}
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">

            {{-- Heading: service — type, and on the right: start date · period --}}
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                    {{ $loop->iteration }}. {{ $block->service_name }}@if ($block->service_type_name) — {{ $block->service_type_name }}@endif
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    From {{ $block->required_from?->format('d M Y') ?? '—' }}@if ($block->periodLabel()) · {{ $block->periodLabel() }}@endif
                </p>
            </div>

            {{-- Answers, grouped under their section headings --}}
            @foreach ($block->answers->groupBy(fn ($a) => $a->section ?? '') as $section => $answers)
                @if ($section !== '')
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $section }}</p>
                @endif
                <dl class="mt-2 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    @foreach ($answers as $answer)
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $answer->question_label }}</dt>
                            <dd class="text-sm text-gray-950 dark:text-white">{{ $answer->displayValue() ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endforeach

            {{-- Cargo details table (only if there are rows) --}}
            @if ($block->cargoRows->isNotEmpty())
                <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cargo details</p>
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                                <th class="py-1.5 pe-3 font-medium">Packaging</th>
                                <th class="py-1.5 pe-3 font-medium">L (cm)</th>
                                <th class="py-1.5 pe-3 font-medium">W (cm)</th>
                                <th class="py-1.5 pe-3 font-medium">H (cm)</th>
                                <th class="py-1.5 pe-3 font-medium">Weight (kg)</th>
                                <th class="py-1.5 pe-3 font-medium">Volume (CBM)</th>
                                <th class="py-1.5 font-medium">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($block->cargoRows as $row)
                                <tr class="border-b border-gray-100 text-gray-950 last:border-0 dark:border-white/5 dark:text-white">
                                    <td class="py-1.5 pe-3">{{ $row->packaging_name }}@if ($row->packaging_specify) ({{ $row->packaging_specify }})@endif</td>
                                    <td class="py-1.5 pe-3">{{ $fmt($row->length_cm) }}</td>
                                    <td class="py-1.5 pe-3">{{ $fmt($row->width_cm) }}</td>
                                    <td class="py-1.5 pe-3">{{ $fmt($row->height_cm) }}</td>
                                    <td class="py-1.5 pe-3">{{ $fmt($row->weight_kg) }}</td>
                                    <td class="py-1.5 pe-3">{{ $fmt($row->volume_cbm) }}</td>
                                    <td class="py-1.5">{{ $row->quantity ?? 'N/A' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Activities (grey tags) --}}
            @php $own = $block->activities->where('is_additional', false); $vas = $block->activities->where('is_additional', true); @endphp
            @if ($own->isNotEmpty())
                <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Work from GTL</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($own as $act)
                        <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs text-gray-700 dark:bg-white/10 dark:text-gray-200">{{ $act->activity_name }}</span>
                    @endforeach
                </div>
            @endif

            {{-- Additional services / VAS (green tags, so they stand out) --}}
            @if ($vas->isNotEmpty())
                <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Additional services (VAS)</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($vas as $act)
                        <span class="rounded-md bg-leaf/15 px-2 py-0.5 text-xs text-brand dark:text-brand-light">{{ $act->activity_name }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <p class="text-sm text-gray-500 dark:text-gray-400">No services added yet.</p>
    @endforelse
</div>
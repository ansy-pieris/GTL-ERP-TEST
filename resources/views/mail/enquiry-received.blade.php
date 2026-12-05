{{-- The customer's confirmation email: a summary of everything in the enquiry (Markdown: no indentation on purpose) --}}
@php
$fmt = fn ($v) => $v === null ? 'N/A' : rtrim(rtrim((string) $v, '0'), '.');   // 40.00 → 40, empty → N/A
@endphp
<x-mail::message>
# We received your enquiry

{{ $greeting }}

Thank you for contacting Global Transportation & Logistics (Pvt) Ltd. Here is a summary of what we received.

<x-mail::panel>
**Reference:** {{ $enquiry->enquiry_no }}<br>
**Received on:** {{ $enquiry->enquiry_date?->format('d M Y') }}<br>
**Company:** {{ $enquiry->customer?->company_name }}<br>
**Contact person:** {{ $enquiry->contact?->name }}
</x-mail::panel>

@foreach ($blocks as $block)
## {{ $loop->iteration }}. {{ $block->service_name }}@if ($block->service_type_name) — {{ $block->service_type_name }}@endif


**Required from:** {{ $block->required_from?->format('d M Y') ?? '—' }}@if ($block->periodLabel()) · {{ $block->periodLabel() }}@endif


@foreach ($block->answers->groupBy(fn ($a) => $a->section ?? '') as $section => $answers)
@if ($section !== '')
**{{ $section }}**

@endif
@foreach ($answers as $answer)
- {{ $answer->question_label }}: **{{ $answer->displayValue() ?? '—' }}**
@endforeach

@endforeach
@if ($block->cargoRows->isNotEmpty())
**Cargo details**

<x-mail::table>
| Packaging | L (cm) | W (cm) | H (cm) | Weight (kg) | Volume (CBM) | Qty |
|:--|:--|:--|:--|:--|:--|:--|
@foreach ($block->cargoRows as $row)
| {{ $row->packaging_name }}@if ($row->packaging_specify) ({{ $row->packaging_specify }})@endif | {{ $fmt($row->length_cm) }} | {{ $fmt($row->width_cm) }} | {{ $fmt($row->height_cm) }} | {{ $fmt($row->weight_kg) }} | {{ $fmt($row->volume_cbm) }} | {{ $row->quantity ?? 'N/A' }} |
@endforeach
</x-mail::table>

@endif
@php
$own = $block->activities->where('is_additional', false)->pluck('activity_name');   // the service's own activities
$vas = $block->activities->where('is_additional', true)->pluck('activity_name');    // additional services (VAS)
@endphp
@if ($own->isNotEmpty())
**Work from GTL:** {{ $own->join(', ') }}

@endif
@if ($vas->isNotEmpty())
**Additional services:** {{ $vas->join(', ') }}

@endif
@endforeach
@if (filled($enquiry->remarks))
## Your remarks

{{ $enquiry->remarks }}

@endif
Our team will contact you shortly. Please quote **{{ $enquiry->enquiry_no }}** if you get in touch.

Regards,<br>
Global Transportation & Logistics (Pvt) Ltd
</x-mail::message>
{{-- The top of every email: GTL logo + company name (instead of the app name) --}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<img src="{{ asset('images/gtl-logo.png') }}" alt="GTL" style="height: 64px; width: auto; display: block; margin: 0 auto 8px;">
<span style="display: block; font-size: 16px; font-weight: bold; color: #065F46;">Global Transportation &amp; Logistics (Pvt) Ltd</span>
</a>
</td>
</tr>
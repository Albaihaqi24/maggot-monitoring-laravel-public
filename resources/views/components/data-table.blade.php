@props(['headings'])
<div {{ $attributes->class(['table-wrap']) }} tabindex="0" role="region" aria-label="Tabel yang dapat digeser"><table class="data-table"><thead><tr>@foreach($headings as $heading)<th scope="col">{{ $heading }}</th>@endforeach</tr></thead><tbody>{{ $slot }}</tbody></table></div>

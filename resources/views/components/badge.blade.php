@props(['tone'=>'green'])
<span {{ $attributes->class(['status-badge','status-'.$tone]) }}>{{ $slot }}</span>

@props(['title','description','reference','height'=>'h-64'])
<section {{ $attributes->class(['card']) }}><h2>{{ $title }}</h2><p class="hint mt-1">{{ $description }}</p><div class="mt-5 {{ $height }}" wire:ignore><canvas x-ref="{{ $reference }}" aria-label="{{ $title }}" role="img"></canvas></div></section>

@props(['text', 'image' => null])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    @if($image)
        <img src="{{ $image }}" alt="" width="240" height="160" loading="lazy" decoding="async">
    @endif
    <p>{{ $text }}</p>
    {{ $slot }}
</div>

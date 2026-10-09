@props(['title' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => 'card']) }}>
    @if($title || isset($actions))
        <div class="card-header">
            @if($title)<h2 class="card-title">{{ $title }}</h2>@endif
            @isset($actions)<div class="card-actions">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div class="card-body{{ $flush ? ' card-body-flush' : '' }}">
        {{ $slot }}
    </div>
</section>
